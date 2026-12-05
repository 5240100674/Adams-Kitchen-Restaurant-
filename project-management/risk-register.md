# Risk register
| ID | Risk | Likelihood | Impact | Mitigation | Owner | Status |
|---|---|---|---|---|---|---|
| R1 | Merge conflicts between members | Low | Medium | Disjoint file packages; git pull --rebase before push | Lead Dev | Open |
| R2 | SMS provider key missing or invalid | Medium | Low | App runs in log mode without a key | Developer | Open |
| R3 | Database config differs per machine | Medium | Medium | config.local.php, never committed | Lead Dev | Open |
| R4 | Member unavailable near deadline | Medium | High | Role rotation; PR reviews by a second member | PM | Open |
| R5 | CI fails on final main | Low | High | Tester checks CI before every merge | Tester | Open |
