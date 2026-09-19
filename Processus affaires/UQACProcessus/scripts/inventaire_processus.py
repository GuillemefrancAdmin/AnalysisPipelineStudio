#!/usr/bin/env python3
"""Step 0: list all process PDFs and write status inventory MD."""

from __future__ import annotations

import argparse
import re
from datetime import date
from pathlib import Path


SCRIPT_DIR = Path(__file__).resolve().parent
DOC_DIR = SCRIPT_DIR / "documentation"  # generated files live beside the scripts

STATUSES = ("a_faire", "en_cours", "extrait", "match", "valide", "ignore", "trop_gros")

# User/manually-set states that must survive a re-run of write_inventory()
# unconditionally, even if some extract file happens to exist for that PDF.
MANUAL_STATUSES = ("ignore", "valide", "en_cours")

# Set by extract_processus.py when a PDF's text is too big for the currently
# loaded model's context (request rejected, or response truncated). Sticky
# across regenerations too -- otherwise auto-detection would silently reset
# it back to a_faire since there's no extract file to detect a status from
# -- but only until a real extract actually appears, unlike MANUAL_STATUSES.
FAILURE_STATUS_TOO_BIG = "trop_gros"


def rel(path: Path, base: Path) -> str:
    """Path relative to base for display; falls back to the absolute path
    instead of crashing when base isn't actually an ancestor (e.g. a wrong --repo)."""
    try:
        return str(path.relative_to(base))
    except ValueError:
        return str(path)


def human_size(n: int) -> str:
    for unit in ("B", "KB", "MB", "GB"):
        if n < 1024 or unit == "GB":
            if unit == "B":
                return f"{n} B"
            return f"{n:.0f} {unit}" if unit == "KB" else f"{n:.1f} {unit}"
        n /= 1024
    return f"{n:.1f} GB"


def slugify(text: str, max_len: int = 60) -> str:
    """Mirror extract_processus.py's slugify() so ids computed here match
    the filenames that script actually produces. Preserves accented letters
    (é, à, ç, …) via Python's Unicode-aware \\w -- only punctuation/
    whitespace collapse to '-'."""
    text = text.strip().lower()
    text = re.sub(r"[^\w]+", "-", text)
    text = text.replace("_", "-")
    text = re.sub(r"-{2,}", "-", text).strip("-")
    return text[:max_len].strip("-") or "processus"


def guess_id(stem: str) -> str | None:
    """Mirror extract_processus.py's guess_id_and_title(): most docs carry an
    "MPxx-Pxx" code, but those without one (e.g. EPP drafts) get an id
    derived from slugify(stem) instead of being left unmatched."""
    m = re.search(r"(MP\d+)\s*[-_]?\s*(P\d+)", stem, re.I)
    if m:
        return f"{m.group(1).upper()}-{m.group(2).upper()}"
    return slugify(stem)[:20].upper()


def find_extract(out_dir: Path, pdf: Path) -> Path | None:
    """Best-effort: match existing traceability MD by id prefix or stem."""
    if not out_dir.is_dir():
        return None
    doc_id = guess_id(pdf.stem)
    candidates = sorted(out_dir.glob("*.md"))
    # ignore template / inventory / this PDF's own raw pdftotext staging copy
    # (run_pdftotext names it exactly f"{pdf.stem}.md" in this same folder;
    # if a run crashed before cleaning it up, it must never pass for an extract)
    skip = {"_TEMPLATE.md", "INVENTAIRE-PROCESSUS.md", f"{pdf.stem}.md"}
    candidates = [c for c in candidates if c.name not in skip and not c.name.startswith("_")]

    if doc_id:
        for c in candidates:
            if c.name.upper().startswith(doc_id.upper() + "-") or c.name.upper().startswith(doc_id.upper() + "."):
                return c
    # fallback: stem contained in filename
    stem_l = pdf.stem.lower()
    for c in candidates:
        if stem_l[:40] in c.stem.lower():
            return c
    return None


def detect_status(extract: Path | None) -> str:
    if extract is None:
        return "a_faire"
    text = extract.read_text(encoding="utf-8", errors="replace")[:4000]
    if re.search(r"phase:\s*validated|status:\s*valide", text, re.I):
        return "valide"
    if re.search(r"phase:\s*match", text, re.I):
        return "match"
    if re.search(r"phase:\s*extract|analyzer:\s*extract", text, re.I):
        return "extrait"
    return "extrait"


def parse_existing_statuses(inv_path: Path) -> dict[str, str]:
    """Preserve manual statuses from a previous inventory when re-running."""
    if not inv_path.is_file():
        return {}
    preserved: dict[str, str] = {}
    for line in inv_path.read_text(encoding="utf-8", errors="replace").splitlines():
        if not line.startswith("|"):
            continue
        cols = [c.strip() for c in line.strip("|").split("|")]
        if len(cols) < 4:
            continue
        name, status = cols[1], cols[3]
        if name in ("Fichier PDF", "---") or not name.endswith(".pdf"):
            continue
        if status in STATUSES:
            preserved[name] = status
    return preserved


def parse_existing_notes(inv_path: Path) -> dict[str, str]:
    """Preserve the Notes column (extract_processus.py writes a failure
    reason there) across a re-run -- write_inventory() otherwise rebuilds
    every row from scratch with an empty note, silently erasing it."""
    if not inv_path.is_file():
        return {}
    preserved: dict[str, str] = {}
    for line in inv_path.read_text(encoding="utf-8", errors="replace").splitlines():
        if not line.startswith("|"):
            continue
        cols = [c.strip() for c in line.strip("|").split("|")]
        if len(cols) < 6:
            continue
        name, note = cols[1], cols[5]
        if name in ("Fichier PDF", "---") or not name.endswith(".pdf"):
            continue
        if note:
            preserved[name] = note
    return preserved


def write_inventory(repo: Path, pdf_dir: Path, out_path: Path, keep_status: bool) -> int:
    pdfs = sorted(pdf_dir.rglob("*.pdf"))
    out_dir = DOC_DIR / "processus"
    previous = parse_existing_statuses(out_path) if keep_status else {}
    previous_notes = parse_existing_notes(out_path) if keep_status else {}

    rows = []
    for i, pdf in enumerate(pdfs, 1):
        extract = find_extract(out_dir, pdf)
        auto = detect_status(extract)
        status = previous.get(pdf.name, auto)
        notes = previous_notes.get(pdf.name, "")
        # if file vanished but status was en_cours/a_faire, keep; if new extract appeared, prefer auto
        if pdf.name in previous and previous[pdf.name] in MANUAL_STATUSES:
            status = previous[pdf.name]
        elif extract is not None and auto in ("extrait", "match", "valide"):
            status = auto
            notes = ""  # a fresh success clears any old failure reason
        elif pdf.name in previous and previous[pdf.name] == FAILURE_STATUS_TOO_BIG:
            # sticky, but only as a fallback -- a real extract (branch above)
            # always wins, so retrying successfully with a bigger-context
            # model clears the flag automatically.
            status = FAILURE_STATUS_TOO_BIG

        rel_extract = rel(extract, repo) if extract else ""
        rows.append(
            (
                i,
                pdf.name,
                human_size(pdf.stat().st_size),
                status,
                rel_extract,
                notes,
            )
        )

    lines = [
        "# Inventaire des processus (PDF)",
        "",
        f"- Dossier source: `{rel(pdf_dir, repo)}`",
        f"- Généré le: {date.today().isoformat()}",
        f"- Total PDF: {len(pdfs)}",
        "",
        "| # | Fichier PDF | Taille | Statut | Fichier extract (si existe) | Notes |",
        "|---|---|---|---|---|---|",
    ]
    for r in rows:
        lines.append(f"| {r[0]} | `{r[1]}` | {r[2]} | {r[3]} | {r[4]} | {r[5]} |")

    counts = {s: 0 for s in STATUSES}
    for r in rows:
        counts[r[3]] = counts.get(r[3], 0) + 1

    lines += [
        "",
        "## Compteurs",
        "",
        "| Statut | Nombre |",
        "|---|---|",
    ]
    for s in STATUSES:
        lines.append(f"| {s} | {counts[s]} |")

    lines += [
        "",
        "## Légende des statuts",
        "- `a_faire`: pas encore traité",
        "- `en_cours`: extraction en cours",
        "- `extrait`: MD extract produit",
        "- `match`: matching code fait",
        "- `valide`: revu / confirmé",
        "- `ignore`: hors périmètre",
        "- `trop_gros`: texte du PDF trop volumineux pour le contexte du modèle "
        "actuellement chargé -- a échoué (troncature ou requête rejetée), à "
        "reprendre avec un modèle à plus grand contexte",
        "",
        "La colonne **Notes** indique la raison du dernier échec pour une ligne "
        "(écrite par `extract_processus.py`) ; elle se vide automatiquement dès "
        "qu'un extract est produit avec succès pour ce PDF.",
        "",
        "## Prochaine action",
        "Traiter les lignes `a_faire` une par une avec `scripts/extract_processus.py` (ou Continue extract).",
        "",
        "```bash",
        "python scripts/extract_processus.py --repo . --limit 1",
        "python scripts/inventaire_processus.py --repo .   # rafraîchir cet inventaire",
        "```",
        "",
    ]

    out_path.parent.mkdir(parents=True, exist_ok=True)
    out_path.write_text("\n".join(lines), encoding="utf-8")
    return len(pdfs)


def main() -> None:
    p = argparse.ArgumentParser(description="Build process PDF inventory Markdown")
    p.add_argument("--repo", type=Path, required=True, help="Repo root")
    p.add_argument(
        "--pdf-dir",
        type=Path,
        default=None,
        help="Default: the UQACProcessus folder (parent of scripts/), searched recursively",
    )
    p.add_argument(
        "--out",
        type=Path,
        default=None,
        help="Default: scripts/documentation/processus/INVENTAIRE-PROCESSUS.md",
    )
    p.add_argument(
        "--reset-status",
        action="store_true",
        help="Do not preserve manual statuses from previous inventory",
    )
    p.add_argument(
        "--overwrite",
        action="store_true",
        help="Overwrite the output file if it already exists (default: refuse and exit)",
    )
    args = p.parse_args()

    repo = args.repo.resolve()
    pdf_dir = (args.pdf_dir or SCRIPT_DIR.parent).resolve()
    out_path = (args.out or (DOC_DIR / "processus" / "INVENTAIRE-PROCESSUS.md")).resolve()

    if not pdf_dir.is_dir():
        raise SystemExit(f"PDF folder not found: {pdf_dir}")
    if out_path.exists() and not args.overwrite:
        raise SystemExit(
            f"{out_path} already exists. Pass --overwrite to replace it "
            "(manual statuses are preserved automatically unless --reset-status is also given), "
            "or pass --out to write somewhere else."
        )

    n = write_inventory(repo, pdf_dir, out_path, keep_status=not args.reset_status)
    print(f"Wrote {out_path} ({n} PDFs)")


if __name__ == "__main__":
    main()
