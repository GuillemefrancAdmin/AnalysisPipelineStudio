# Analysis State Directory

This directory is intentionally kept outside the source tree so the analysis workflow can manage queue state, per-file progress, and checkpoints without polluting the source code.

## Purpose

- track the discovered file queue
- persist per-file status and progress
- keep resumable checkpoints for interrupted runs
- store generated operational metadata separate from code files

## Structure

```text
.analysis-state/
├── README.md
├── MANIFEST.md
├── queue/
│   └── manifest.json
├── states/
│   └── <source-file-name>.state.json
├── checkpoints/
│   └── <timestamp>-checkpoint.json
└── outputs/
    └── generated-analysis-artifacts/
```

## State file convention

Each file under `states/` follows the base state file naming pattern:

`<source-file-name>.state.json`

Example:

`module_123.cobol.state.json`

This file should record, as JSON fields:

- source_path
- current_status
- analysis_type
- last_completed_stage
- updated_at
- blockers_or_errors
- next_action
- output_references

## Checkpoint file convention

Each file under `checkpoints/` follows the naming pattern:

`<timestamp>-checkpoint.json`

Example:

`2026-09-17T00-00-00Z-checkpoint.json`

A checkpoint records a point-in-time snapshot of the run so processing can resume without rescanning every state file. It should record, as JSON fields:

- checkpoint_id
- created_at
- run_id
- last_processed_file (path, state_file, last_completed_stage, status)
- queue_progress (total_files, completed, in_progress, queued, blocked, failed)
- next_action

See `templates/checkpoint-template.json` for the exact shape.

## Operating rules

1. Never mix state files into the application source directories.
2. Keep file processing one-at-a-time.
3. Rescan the repository on each turn to refresh the file list.
4. Update the base state file after every completed stage.
5. Use checkpoints for resumable execution.
6. Treat the queue orchestrator as a first-class workflow participant, not as an implicit background step.
