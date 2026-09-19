# Analysis Manifest

This file defines the operational metadata for the repository-wide file analysis workflow.

## Root configuration

- repository_root: `F:\analysistool`
- state_root: `.analysis-state/`
- discovery_scope:
  - `source code/**`
  - `Processus affaires/**`
  - `documentation/**` (for supporting context only)
- processing_mode: `one-file-at-a-time`
- state_storage: `outside source tree`

## Queue model

The orchestrator should generate a manifest with these fields:

```json
{
  "run_id": "2026-09-17T00:00:00Z",
  "status": "pending",
  "scan_each_turn": true,
  "files": [
    {
      "path": "source code/Gesacad cobol/gesacad/cobol/xxx.scb",
      "file_name": "xxx.scb",
      "analysis_type": "legacy-source-analysis",
      "status": "queued",
      "last_completed_stage": null,
      "last_updated": null,
      "state_file": ".analysis-state/states/xxx.scb.state.json",
      "token_usage": {
        "run_total_tokens": 0,
        "run_total_elapsed_seconds": 0,
        "agents": {
          "sanitizer_context_ingestion_agent": {
            "model_name": "",
            "started_at": null,
            "ended_at": null,
            "elapsed_seconds": 0,
            "total_tokens": 0
          }
        }
      }
    }
  ]
}
```

## Per-file state template

Each file state record should include:

- file_path
- file_type
- analysis_type
- status
- last_completed_stage
- started_at
- completed_at
- error_summary
- next_action
- evidence_summary
- output_reference
- token_usage.run_total_tokens
- token_usage.run_total_elapsed_seconds
- token_usage.agents.<agent_name>.model_name
- token_usage.agents.<agent_name>.started_at, ended_at, elapsed_seconds
- token_usage.agents.<agent_name>.prompt_tokens, completion_tokens, total_tokens

## Resume policy

If a run is interrupted:

1. rescan the repository for the current file set
2. load the queue manifest and the base state files
3. find the most recent incomplete state record
4. continue from the last completed stage
5. update the base state file before moving to the next file
