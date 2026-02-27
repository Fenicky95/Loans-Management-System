# Developer Scripts

This folder contains developer/test utility scripts that are not used by the application at runtime.

- You can run any script here from the project root, for example:

```powershell
# Windows PowerShell
php scripts\test_basic_web.php
```

- These scripts are safe to exclude from production deployments. If you package or archive the app, consider excluding the `scripts/` folder.

Common groups:
- test_*.php: Ad-hoc verification and diagnostics
- debug_*.php: Debug tools
- check_*.php: Environment/data checks
- final_*.php: Last-mile validation scripts
- direct_*.php: Direct DB/storage operations for investigation
- Other one-off helpers

