# State records

This folder contains the per-file progress records used by the file-by-file analysis workflow.

Each file follows the base JSON state file rule below:

`<source-file-name>.state.json`

Example:

`module_123.scb.state.json`

Each JSON record should be updated when:

- a file is discovered during the repository scan
- analysis starts
- a stage completes
- a file is blocked or fails
- a file is marked complete

The orchestrator must maintain the status values consistently:

- queued
- in_progress
- blocked
- completed
- failed

The repository must be rescanned on each turn so the current queue reflects the latest workspace state. Do not store these files inside application source folders.
