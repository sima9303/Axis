# Axis — implementation roadmap

Status: beta; not ready for production.

1. Preserve the selected visual baseline (Dot Display identity, Form typography, Ambient White / Blue).
2. Audit responsive layout and accessibility at mobile, tablet and desktop widths, fix and retest.
3. Implement a standalone WordPress theme, tested in staging with existing posts.
4. Validate compatibility, security, accessibility, performance and SEO/structured data.
5. Package an installable ZIP and publish a reviewed release.

## Workflow
- `main`: reviewed stable code; no production release yet.
- `develop`: integration and preview work.
- Use Issues and PRs for scoped changes and review.
- Version format `XX.Y.ZZZ`; last three digits start with `0` for beta and `1–9` for public versions.
- Do not commit credentials, private data or third-party article assets without redistribution rights.
- Never deploy to gadget-fun.com until staging verification and release approval. Existing Cocoon installation remains unchanged.
