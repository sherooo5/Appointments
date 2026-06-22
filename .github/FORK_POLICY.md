# Fork-Handling Policy für appointment

## WICHTIG: Dies ist ein divergenter Fork

Dieses Repo ist **kein** Contributor-to-SergeyMosin/Appointments mehr.
Wir verfolgen einen komplett anderen Entwicklungs-zweig mit 17+ eigenen Commits.

## Push-Ziele NUR:

- ✅ `origin` → `sherooo5/Appointments` (UNSERE Version) — HIER PUSHEN
- ❌ **NIEMALS** nach `SergeyMosin/Appointments` pushen!
- ⚠️ `upstream` dient nur zum lesen (`fetch`) — niemals `push upstream <branch>`

## Branch-Strategie:

- Alle eigenen Änderungen auf Feature-Branches (keine direkt auf master)
- `origin/master` = unsere Releases
- Bei upstream-Konflikten: Rebase statt Merge
- Keine PRs gegen SergeyMosin/master erstellen!

## agents.md Policy:

Opencode-Agenten müssen:
1. Immer nach `git remote get-url origin` fragen — sicherstellen es zeigt auf `sherooo5/Appointments`
2. Vor ANYMERGE prüfen ob der Branch mit unserer Fork-Strategie kompatibel ist
3. Keine externen Code-Standards anstreben wenn sie konfligieren mit unserer eigenen Richtung
