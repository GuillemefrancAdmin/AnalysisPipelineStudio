#!/usr/bin/env python3
"""
Extract-only batch: one business-process PDF at a time → structured MD.

Requires:
  - pdftotext (poppler-utils)
  - LM Studio local server (OpenAI-compatible) running
  - Python 3.10+ (stdlib only)

Example:
  python scripts/extract_processus.py \\
    --repo /path/to/sigare \\
    --limit 3
"""

from __future__ import annotations

import sys

# Windows consoles default stdout/stderr to the legacy code page (cp1252),
# which can't encode characters like '→' used in status prints below and
# crashes the whole batch on the very first file. Force UTF-8 unconditionally.
for _stream in (sys.stdout, sys.stderr):
    if hasattr(_stream, "reconfigure"):
        _stream.reconfigure(encoding="utf-8", errors="replace")

import argparse
import json
import re
import sys
import time
import urllib.error
import urllib.request
from datetime import date
from pathlib import Path


SCRIPT_DIR = Path(__file__).resolve().parent
DOC_DIR = SCRIPT_DIR / "documentation"  # generated files live beside the scripts

DEFAULT_BASE_URL = "http://127.0.0.1:1234/v1"
DEFAULT_MODEL = "local-model"  # LM Studio often ignores this if only one model loaded


class ExtractError(RuntimeError):
    """One PDF's LLM call failed (timeout, network, bad response, ...).

    Raised instead of SystemExit so the batch loop in main() can catch it,
    report it, and move on to the next PDF instead of aborting a whole
    multi-hour/overnight run over one slow or flaky file.
    """


class ContextTooSmallError(ExtractError):
    """The currently loaded model's context window is too small for this
    document -- either LM Studio rejected the request outright, or the
    response got cut off mid-generation (finish_reason=length).

    A distinct subclass (not just ExtractError) so main()'s batch loop can
    flag these PDFs "trop_gros" in the inventory instead of leaving them
    looking like an ordinary retry-me failure.
    """


def rel(path: Path, base: Path) -> str:
    """Path relative to base for display; falls back to the absolute path
    instead of crashing when base isn't actually an ancestor (e.g. a wrong --repo)."""
    try:
        return str(path.relative_to(base))
    except ValueError:
        return str(path)


SYSTEM_PROMPT = """Tu es un analyste de processus métier / systèmes legacy (UQAC, SIGARE).
Tu fais UNIQUEMENT la phase EXTRACT (pas le matching code source).

Règles dures:
- Les codes document (MP, P, A, T) sont des libellés seulement, jamais une preuve de lien code.
- Extrais le contenu du processus: activités, tâches, systèmes, artefacts cités dans le texte.
- Beaucoup d'étapes sont Word/Outlook/papier: classe-les en hors code.
- Ne invente pas de fichiers source. Si le doc cite un artefact (ex. aef_1_1_1.osq), recopie-le tel quel.
- Réponds en français pour les champs narratifs.
- Les en-têtes de tableaux doivent rester EXACTEMENT comme dans le gabarit (anglais).
- Remplis les sections 1, 2, 3, 4, 7, 8, 10, 11.
- Sections 5, 6, 9: laisse clairement en pending / vides (phase match plus tard).
- YAML frontmatter: phase: extract, status: draft, analyzer: extract-script.
- Output: UN seul document Markdown complet, rien avant ni après.
"""


def slugify(text: str, max_len: int = 60) -> str:
    """Filesystem-safe slug that PRESERVES accented letters (é, à, ç, …)
    instead of silently dropping them. Python's \\w is Unicode-aware, so it
    matches letters from any script/diacritic; only actual punctuation and
    whitespace (which Windows filenames mostly forbid anyway, or which just
    look bad in a slug) collapse to a single '-'.
    """
    text = text.strip().lower()
    text = re.sub(r"[^\w]+", "-", text)
    text = text.replace("_", "-")  # \w matches '_' too; keep slugs hyphen-only
    text = re.sub(r"-{2,}", "-", text).strip("-")
    return text[:max_len].strip("-") or "processus"


def guess_id_and_title(pdf_name: str) -> tuple[str, str]:
    """Best-effort id/title from the filename ONLY.

    Deliberately never looks at the PDF body text: these documents routinely
    cross-reference *other* processes by code (e.g. "voir MP1-P2"), and a
    body-text scan can mistake that mention for this document's own id,
    silently colliding its output with the actually-referenced process.
    """
    stem = Path(pdf_name).stem
    m = re.search(r"(MP\d+)\s*[-_]?\s*(P\d+)", stem, re.I)
    if m:
        doc_id = f"{m.group(1).upper()}-{m.group(2).upper()}"
        title = stem[m.end():].strip(" -_")
    else:
        doc_id = slugify(stem)[:20].upper()
        title = stem

    # drop a trailing " V1" / " - Version 2" style version suffix
    title = re.sub(r"\s*[-–]?\s*V(?:ersion)?\.?\s*\d+(?:[.,]\d+)?\s*$", "", title, flags=re.I)
    title = re.sub(r"\s+", " ", title).strip()
    return doc_id, title or stem


def run_pdftotext(pdf: Path, out_md: Path) -> str:
    import subprocess

    out_md.parent.mkdir(parents=True, exist_ok=True)
    # plain text first
    txt_path = out_md.with_suffix(".txt")
    # -enc UTF-8: pdftotext defaults to Latin-1-ish output on this system, and
    # the read below decodes as UTF-8 with errors="replace" -- without this
    # flag every accented French character (this corpus is all French) comes
    # back as a byte sequence that isn't valid UTF-8 and gets silently
    # replaced with "�" before the text ever reaches the model.
    cmd = ["pdftotext", "-layout", "-enc", "UTF-8", str(pdf), str(txt_path)]
    try:
        subprocess.run(cmd, check=True, capture_output=True, text=True)
    except subprocess.CalledProcessError as e:
        # exit 1 = couldn't open the PDF (corrupt/encrypted), 2 = couldn't
        # open the OUTPUT file (classic Windows MAX_PATH=260 overflow was
        # one real cause here -- callers should keep out_md short). Either
        # way, one bad PDF must not kill the whole batch.
        raise ExtractError(
            f"pdftotext failed (exit {e.returncode}) on {pdf.name}: {e.stderr.strip() or e}"
        ) from e
    raw = txt_path.read_text(encoding="utf-8", errors="replace")
    txt_path.unlink(missing_ok=True)

    header = (
        f"<!-- auto-extracted from {pdf.name} on {date.today().isoformat()} -->\n\n"
        f"# {pdf.stem}\n\n"
    )
    out_md.write_text(header + raw, encoding="utf-8")
    return raw


def already_done(out_path: Path, force: bool) -> bool:
    if force or not out_path.exists():
        return False
    text = out_path.read_text(encoding="utf-8", errors="replace")[:4000]
    # Mirror inventaire_processus.py's detect_status(): some models comply
    # with "analyzer: extract-script" in the frontmatter but drop the
    # "phase: extract" line the prompt also asked for. Checking phase: alone
    # (as this used to) makes such a file look unfinished forever, so every
    # run re-burns LLM time re-extracting something that's already good.
    return bool(re.search(
        r"phase:\s*extract|analyzer:\s*extract"
        r"|phase:\s*match|analyzer:\s*match"
        r"|phase:\s*validated|status:\s*valide",
        text,
        re.I,
    ))


def chat_completion(
    base_url: str,
    model: str,
    system: str,
    user: str,
    temperature: float = 0.2,
    timeout: int = 1800,
) -> str:
    url = base_url.rstrip("/") + "/chat/completions"
    payload = {
        "model": model,
        "temperature": temperature,
        "messages": [
            {"role": "system", "content": system},
            {"role": "user", "content": user},
        ],
    }
    data = json.dumps(payload).encode("utf-8")
    req = urllib.request.Request(
        url,
        data=data,
        headers={"Content-Type": "application/json"},
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=timeout) as resp:
            body = json.loads(resp.read().decode("utf-8"))
    except urllib.error.HTTPError as e:
        # HTTPError is a URLError subclass but means the server WAS reached
        # and rejected the request (e.g. context overflow, bad model id) --
        # surface its response body instead of the misleading "can't reach" text.
        detail = e.read().decode("utf-8", errors="replace")
        if "exceed_context_size_error" in detail or "exceeds the available context size" in detail:
            raise ContextTooSmallError(
                f"Request rejected -- exceeds the loaded model's context size:\n{detail}"
            ) from e
        raise ExtractError(f"LM Studio rejected the request ({e.code} {e.reason}):\n{detail}") from e
    except urllib.error.URLError as e:
        raise ExtractError(
            f"Cannot reach LM Studio at {url}\n"
            f"Start the local server and load your model.\n{e}"
        ) from e
    except TimeoutError as e:
        # Reading the response (as opposed to opening the connection) times
        # out as a bare TimeoutError, not urllib.error.URLError -- urllib's
        # OSError->URLError wrapping only covers the request-send step, so
        # this needs its own handler or it escapes as an unhandled traceback.
        raise ExtractError(
            f"LM Studio did not respond within {timeout}s for this file "
            f"(model still generating a long response?). "
            f"Raise --timeout, or reduce --max-chars for this document, and retry."
        ) from e

    usage = body.get("usage") or {}
    if usage:
        prompt_t = usage.get("prompt_tokens", "?")
        completion_t = usage.get("completion_tokens", "?")
        total_t = usage.get("total_tokens", "?")
        print(f"  tokens: prompt={prompt_t} completion={completion_t} total={total_t}")
    else:
        print("  tokens: LM Studio response had no usage field")

    try:
        choice = body["choices"][0]
        content = choice["message"]["content"]
    except (KeyError, IndexError, TypeError) as e:
        raise ExtractError(f"Unexpected LM Studio response: {body!r}") from e

    # finish_reason == "length" means the model hit the context/response
    # ceiling mid-generation -- the file it wrote is cut off, not finished.
    # Frontmatter fields like "analyzer: extract-script" land near the top,
    # BEFORE the cutoff, so already_done() would otherwise mistake a
    # truncated file for a good one and never retry it. Fail loudly instead
    # of silently writing partial output as if it were done.
    if choice.get("finish_reason") == "length":
        raise ContextTooSmallError(
            f"Response was truncated (finish_reason=length) at {usage.get('total_tokens', '?')} "
            f"total tokens -- the model's loaded context window is too small for this "
            f"document. Load the model with a larger context length in LM Studio "
            f"(check /api/v0/models for loaded_context_length) and retry."
        )

    return content


def strip_fences(md: str) -> str:
    md = md.strip()
    if md.startswith("```"):
        md = re.sub(r"^```(?:markdown|md)?\s*", "", md)
        md = re.sub(r"\s*```$", "", md)
    return md.strip() + "\n"


# Sections that belong to the later "match" phase, never to this EXTRACT
# pass. The prompt already tells the model to leave them pending, but on
# longer/richer source documents models sometimes ignore that and fabricate
# plausible-looking "verified" artefact paths anyway (observed on the
# largest real PDF in this corpus, at both temperature 0.0 and 0.2 -- it's
# not sampling noise, the model just overrides the instruction once there's
# enough material to be "helpful" with). Enforced here in code instead of
# trusted to the prompt, so it holds regardless of model choice.
PENDING_SECTIONS = (5, 6, 9)

_SECTION_HEADER_RE = re.compile(r"^##\s*(\d+)\.\s", re.M)

_template_sections_cache: dict[int, str] | None = None


def split_into_sections(md: str) -> dict[int, str]:
    """Split a template-shaped markdown body into {section_number: block}.

    Key 0 holds everything before the first "## N." heading (title, YAML
    frontmatter, etc). Matches on the "## N." prefix only, not the exact
    title text, so it's robust to a model rewording a heading slightly.
    """
    matches = list(_SECTION_HEADER_RE.finditer(md))
    if not matches:
        return {0: md}
    sections: dict[int, str] = {0: md[: matches[0].start()]}
    for i, m in enumerate(matches):
        end = matches[i + 1].start() if i + 1 < len(matches) else len(md)
        sections[int(m.group(1))] = md[m.start():end]
    return sections


def enforce_pending_sections(content: str, template: str) -> str:
    """Force sections 5, 6, 9 back to the template's blank placeholder rows,
    no matter what the model put there, and rebuild the doc in canonical
    section order (1..11). A section the model dropped entirely is restored
    from the template too, empty."""
    global _template_sections_cache
    if _template_sections_cache is None:
        _template_sections_cache = split_into_sections(template)
    llm_sections = split_into_sections(content)
    tmpl_sections = _template_sections_cache

    parts = [llm_sections.get(0, "")]
    for n in range(1, 12):
        if n in PENDING_SECTIONS:
            parts.append(tmpl_sections.get(n, ""))
        else:
            parts.append(llm_sections.get(n) or tmpl_sections.get(n, ""))
    return "".join(parts).strip() + "\n"


def build_user_prompt(
    template: str,
    doc_id: str,
    title: str,
    pdf_name: str,
    source_md: str,
    process_text: str,
    max_chars: int,
) -> str:
    clipped = process_text
    note = ""
    # max_chars <= 0 means "no limit" (the default): send the full text
    # uncut. See --max-chars help for why this is safe with a large-context
    # model -- these PDFs' extracted text tops out around ~95k chars anyway.
    if max_chars > 0 and len(process_text) > max_chars:
        clipped = process_text[:max_chars]
        note = (
            f"\n\n[NOTE] Texte tronqué à {max_chars} caractères sur "
            f"{len(process_text)}. Priorise activités, tâches, Application, "
            f"Fonctions SIGARE, artefacts cités.\n"
        )

    return f"""Produit le fichier de traçabilité EXTRACT en suivant ce gabarit à la lettre.

## Métadonnées à mettre dans le frontmatter
- id: {doc_id}
- title: {title}
- source_pdf: {pdf_name}
- source_md: {source_md}
- analyzed_at: {date.today().isoformat()}
- analyzer: extract-script
- phase: extract
- status: draft

## Gabarit
{template}

## Texte du processus
{clipped}
{note}
"""




def process_one(
    pdf: Path,
    repo: Path,
    template: str,
    base_url: str,
    model: str,
    max_chars: int,
    force: bool,
    sleep_s: float,
    timeout: int = 1800,
) -> Path | None:
    processus_dir = DOC_DIR / "processus"
    out_dir = processus_dir  # final LLM extract MDs live alongside the staging text
    processus_dir.mkdir(parents=True, exist_ok=True)

    # Convert PDF → md source
    doc_id, title = guess_id_and_title(pdf.name)
    slug = slugify(title)
    out_path = out_dir / f"{doc_id}-{slug}.md"

    # Short, doc_id-based name -- NOT pdf.stem. Some of these PDF titles run
    # 150+ chars, and combined with this folder's own path prefix that blew
    # past Windows' classic 260-char MAX_PATH (pdftotext's exit-2 "can't open
    # output file" on MP01-P02, whose .txt landed at 261 chars). The leading
    # "_" also makes inventaire_processus.py's find_extract() skip it as a
    # staging file instead of mistaking it for a real extract.
    source_md_path = processus_dir / f"_src-{doc_id}.md"
    print(f"  pdftotext → {rel(source_md_path, repo)}")
    raw = run_pdftotext(pdf, source_md_path)

    if already_done(out_path, force):
        print(f"  skip (exists): {rel(out_path, repo)}")
        source_md_path.unlink(missing_ok=True)
        return None

    print(f"  LM Studio extract → {out_path.name}")
    user_prompt = build_user_prompt(
        template=template,
        doc_id=doc_id,
        title=title,
        pdf_name=pdf.name,
        source_md=rel(source_md_path, repo),
        process_text=raw,
        max_chars=max_chars,
    )
    content = chat_completion(base_url, model, SYSTEM_PROMPT, user_prompt, timeout=timeout)
    content = strip_fences(content)
    content = enforce_pending_sections(content, template)
    out_path.write_text(content, encoding="utf-8")
    print(f"  wrote {rel(out_path, repo)} ({len(content)} chars)")
    # source_md_path was only staging text for the prompt above; it's fully
    # regenerable from the PDF via pdftotext, so don't keep it around once
    # the LLM extract exists (source_md in the frontmatter stays as a record
    # of what it was named, even though the file itself is now gone).
    source_md_path.unlink(missing_ok=True)
    if sleep_s > 0:
        time.sleep(sleep_s)
    return out_path


def main() -> None:
    p = argparse.ArgumentParser(description="Extract IT-oriented process MDs from PDFs via LM Studio")
    p.add_argument("--repo", type=Path, required=True, help="Repo root containing docs/")
    p.add_argument(
        "--pdf-dir",
        type=Path,
        default=None,
        help="Default: the UQACProcessus folder (parent of scripts/), searched recursively",
    )
    p.add_argument(
        "--template",
        type=Path,
        default=None,
        help="Default: scripts/processus-template.md",
    )
    p.add_argument("--base-url", default=DEFAULT_BASE_URL, help="LM Studio OpenAI base URL")
    p.add_argument(
        "--model",
        default=None,
        help="Model id. Default: don't try to guess which model to use -- send a "
        "placeholder id and let LM Studio route the request to whatever it's "
        "currently serving.",
    )
    p.add_argument("--limit", type=int, default=1, help="Max PDFs this run (default: 1, one file at a time; 0 = all)")
    p.add_argument("--force", action="store_true", help="Overwrite existing extract MDs")
    p.add_argument(
        "--max-chars",
        type=int,
        default=0,
        help="Max process text chars sent to the model, 0 = no limit (default). "
        "The largest PDF in this corpus only yields ~95k chars of text, well "
        "within a 128k-token context, so sending everything is safe here.",
    )
    p.add_argument("--sleep", type=float, default=1.0, help="Pause between files (seconds)")
    p.add_argument(
        "--timeout",
        type=int,
        default=3600,
        help="Max seconds to wait for LM Studio's response per file (default: 3600 = 60 min; "
        "raised from 30 min now that --max-chars defaults to unlimited input)",
    )
    args = p.parse_args()

    repo = args.repo.resolve()
    pdf_dir = (args.pdf_dir or SCRIPT_DIR.parent).resolve()
    template_path = (args.template or (SCRIPT_DIR / "processus-template.md")).resolve()

    if not pdf_dir.is_dir():
        sys.exit(f"PDF dir not found: {pdf_dir}")
    if not template_path.is_file():
        sys.exit(f"Template not found: {template_path}")

    # ensure pdftotext exists
    import shutil

    if not shutil.which("pdftotext"):
        sys.exit("pdftotext not found. Install poppler-utils (Linux) or poppler (macOS/Windows).")

    template = template_path.read_text(encoding="utf-8")
    pdfs = sorted(pdf_dir.rglob("*.pdf"))
    if not pdfs:
        sys.exit(f"No PDF files in {pdf_dir}")

    # No auto-detection/guessing across LM Studio's loaded models: past
    # attempts at picking "the" chat model got it wrong more than once
    # (grabbed an embedding model, or a model loaded at a too-small context
    # length). Just send the placeholder id and let LM Studio itself route
    # to whatever it's actually serving -- --model still overrides this for
    # a specific choice.
    model = args.model or DEFAULT_MODEL
    print(f"Using model: {model}" + ("" if args.model else " (LM Studio default)"))

    if args.limit > 0:
        pdfs = pdfs[: args.limit]

    sys.path.insert(0, str(SCRIPT_DIR))
    from inventaire_processus import write_inventory  # noqa: E402

    inv_out = DOC_DIR / "processus" / "INVENTAIRE-PROCESSUS.md"

    def refresh_inventory() -> None:
        # Re-run after EVERY file the LLM finishes (not just once at the end
        # of the whole batch), so the inventory's flag for a process turns
        # green the moment its extract lands on disk, even if the run keeps
        # going for hours on the remaining files or gets interrupted.
        try:
            n = write_inventory(repo, pdf_dir, inv_out, keep_status=True)
            print(f"  Inventaire mis à jour: {rel(inv_out, repo)} ({n} PDFs)")
        except Exception as e:
            print(f"[warn] Could not refresh {rel(inv_out, repo)}: {e}")

    def record_failure(pdf_name: str, reason: str, status: str | None = None) -> None:
        # Patch this PDF's row in-place right now (Notes column, and Statut
        # too when given) rather than waiting for the next refresh_inventory()
        # -- that only runs after a SUCCESSFUL file, and may never run again
        # if every remaining file also fails. inventaire_processus.py's
        # parse_existing_notes()/sticky-status logic then carries this
        # forward across later regenerations until a real extract for this
        # PDF appears, at which point it's cleared automatically.
        if not inv_out.is_file():
            return
        # keep the row on one line, single-line reason, no '|' (breaks the
        # markdown table's column split on read-back)
        note = " ".join(reason.split())[:200].replace("|", "/")
        lines = inv_out.read_text(encoding="utf-8", errors="replace").splitlines()
        target = f"`{pdf_name}`"
        for i, line in enumerate(lines):
            if not line.startswith("|"):
                continue
            cols = [c.strip() for c in line.strip("|").split("|")]
            if len(cols) < 6 or cols[1] != target:
                continue
            if status is not None:
                cols[3] = status
            cols[5] = note
            lines[i] = "| " + " | ".join(cols) + " |"
            break
        else:
            return  # row not found -- inventory stale/out of sync, skip silently
        inv_out.write_text("\n".join(lines) + "\n", encoding="utf-8")

    if not inv_out.is_file():
        # record_failure() patches an existing row -- make sure one exists
        # even if the very first file in a brand new run fails before any
        # success has triggered refresh_inventory().
        refresh_inventory()

    print(f"Repo: {repo}")
    print(f"PDFs: {len(pdfs)} from {pdf_dir}")
    done = 0
    skipped = 0
    failed: list[str] = []
    for i, pdf in enumerate(pdfs, 1):
        print(f"[{i}/{len(pdfs)}] {pdf.name}")
        try:
            result = process_one(
                pdf=pdf,
                repo=repo,
                template=template,
                base_url=args.base_url,
                model=model,
                max_chars=args.max_chars,
                force=args.force,
                sleep_s=args.sleep,
                timeout=args.timeout,
            )
        except ContextTooSmallError as e:
            # Request rejected outright, or truncated mid-generation: the
            # loaded model's context is too small for this document. Flag
            # it "trop_gros" in the inventory (instead of plain a_faire) so
            # it's easy to filter and revisit with a bigger-context model,
            # per the user's request, rather than looking like any other
            # retry-me failure.
            print(f"  [FAILED - trop gros] {e}")
            failed.append(pdf.name)
            record_failure(pdf.name, str(e), status="trop_gros")
            continue
        except ExtractError as e:
            # One slow/flaky file (timeout, LM Studio hiccup, ...) must not
            # kill an unattended overnight run over the other ~244 files --
            # log it and move on; it stays "a_faire" and can be retried later.
            # The reason still gets recorded in the inventory's Notes column
            # so it's visible without having to dig through terminal scrollback.
            print(f"  [FAILED] {e}")
            failed.append(pdf.name)
            record_failure(pdf.name, str(e))
            continue
        if result is None:
            skipped += 1
        else:
            done += 1
            refresh_inventory()

    print(f"\nFinished. extracted={done} skipped={skipped} failed={len(failed)} total={len(pdfs)}")
    if failed:
        print("Failed files (still a_faire, safe to retry):")
        for name in failed:
            print(f"  - {name}")


if __name__ == "__main__":
    main()
