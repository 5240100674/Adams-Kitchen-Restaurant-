# Integration log
Problems found after or during merging, and how each was fixed.

| Date | Problem | Cause | Fix | Who |
|---|---|---|---|---|
| 2026-12-04 | CI failed on the tests PR (Import database step) | db/adams_kitchen_db.sql was not in main yet | Merged the database PR first, then updated the tests branch | Lead Developer |
| 2026-12-05 | A member's branch contained rewritten copies of other people's commits | A rebase over the whole history re-authored commits that came from main | Reset the branch to origin/main, re-committed only that member's files, force-pushed with --force-with-lease | Lead Developer |
| 2026-12-05 | Commits were not linked to a member's GitHub profile | Commit email was not on that GitHub account | Changed the commit email and re-pushed the branch before merging | Lead Developer |
| 2026-12-05 | .gitignore was the old Python version and did not ignore config.local.php | The repo started from a Python template | Replaced it with the PHP version in a pull request | Lead Developer |
