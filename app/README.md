# Analysis Pipeline Studio

A native Windows desktop app (WPF, .NET 8) for defining, running, monitoring,
and fully controlling any number of local, multi-stage LLM **workflows** —
replacing `scripts/*.ps1`.

**Workflow** is the app's core concept: an ordered list of stages (each made
of one or more sequential steps, each its own prompt/model unit), a shared
output schema, and one or more source roots to scan and queue files from.
Every workflow lives under its own `workflows/<workflow-id>/` directory with
isolated run state under `.analysis-state/<workflow-id>/`.

The original 9-stage COBOL/4GL/PHP legacy source and business-process
analysis is not special-cased by the app — it ships as the built-in default
workflow, `legacy-source-analysis`, migrated in from the repository's
original `skills/`, `templates/source-code-analysis-schema.json`, and
`.analysis-state/` content with no loss of existing run history. See
`openspec/changes/analysis-pipeline-gui/design.md` for the full rationale.

`scripts/*.ps1` is superseded by this app. The scripts remain in the
repository for reference during the transition but are no longer the
supported way to run any workflow once this app is in normal use.

## Solution layout

- `AnalysisPipelineStudio.Core` — shared library: workflow/state models,
  on-disk read/write helpers, the pipeline engine (queue discovery, step
  execution, stall guard, checkpoints, run control), the legacy migration,
  and Windows Task Scheduler integration. No UI dependency, so it's usable
  headlessly (e.g. from the scheduled/headless launch mode).
- `AnalysisPipelineStudio` — the WPF application: workflow management, the
  first-run LLM setup wizard, the dashboard, stage/canvas/schema editors, the
  output browser, scheduling UI, and the in-app chatbot.

## Building and running

Requires the .NET 8 SDK and the WPF/WindowsDesktop workload (comes with
Visual Studio's ".NET desktop development" workload, or
`dotnet workload install` on a machine without VS).

```powershell
dotnet build app/AnalysisPipelineStudio.slnx
dotnet run --project app/AnalysisPipelineStudio
```

On first launch, the app requires completing the LLM setup wizard (endpoint
URL + model name, tested live) before any other feature — workflow
management, the dashboard, editors, or output browser — becomes reachable.
That connection can be changed later from Settings.

## Headless / scheduled runs

`AnalysisPipelineStudio.exe --headless --workflow <workflow-id>` runs the
named workflow to completion (or until stopped / a scheduled time limit)
with no window shown, then exits. If an interactive instance of the app is
already running, the headless launch hands the run request to it over a
named pipe instead of starting a second process. This is the launch mode
Windows Scheduled Tasks created from the Scheduling view use.
