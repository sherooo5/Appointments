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

---

# ⚠️ Nextcloud App Review Checklist (IMMER prüfen)

Diese App ist keine eigenstaendige Website sondern ein **Nextcloud-Core-Plugin**. Vor jedem Commit/PR zwingend alle Punkte geprueft haben.

## Architektur-Gating
1. Controller = du nn — keine Business-Logic in `Controller/*` → alles in Services ✅ / ❌?
2. Keine raw DB-Queries in Controllern oder Services — ueber Mapper ✅ / ❌?
3. Dependency Injection via Constructor Typ-Hinting (kein Service-Locator) ✅ / ❌?
4. Events/Listeners im `Listener/` Ordner — nie inline ausgelost ✅ / ❌?

## Coding-Standards
1. PSR-12 ✅ / ❌?
2. Namespace: `OCA\Appointments\[Subdir]` ✅ / ❌?
3. `OCP\*` Interfaces statt konkreter Implementierungen ✅ / ❌?
4. Keine hard-codierten Pfade — immer `$this->config->getAppData()` oder `OC::SERVERROOT` ✅/❌?

## Security (CRITICAL)
1. **CSRF-Token** praefikt bei ALLEN POST/PUT/DELETE ✅ / ❌? ← BLOCKING
2. **Input-Sanitization** via Nextcloud Validator ✅ / ❌? ← BLOCKING
3. Output-Escaping via `OC_Util::sanitizeHTML($value)` ✅ / ❌?
4. KEIN `eval()`, raw `$cmd` in `shell_exec()`, raw SQL ← IMMEDIATE REJECTION
5. User-ID immer aus Token/Session validiert, nicht aus Request ✅ / ❌?

## DB & Migrations
1. Migrationen als separate Migrations-Klassen ✅ / ❌?
2. Table-Struktur definiert und geprueft ✅ / ❌?
3. html_body-Spalte fuer HTML-Templates gesetzt ✅ / ❌?

## Nextcloud Core-Integration (Nextcloud-spezifisch!)
1. Mail IMMER via `IMailer` — KEIN eigener SMTP-Client ✅ / ❌? ← BLOCKING
2. setHtmlBody() mit PlainText-Fallback fur HTML-Templates ✅ / ❌? ← BLOCKING
3. html_body-Wert nicht null/leer wenn Template HTML ist? ✅ / ❌? ← BLOCKING
4. CalDAV/CardDAV via `OCP\DAV` APIs, keine eigenen Protokolle ✅ / ❌?
5. Notifications via `INotificationManager` ✅ / ❌?

## Version Compatibility
1. info.xml min-version aktuell und korrekt? ✅ / ❌? (aktuell: 28)
2. Breaking API-Calls ohne Polyfill? ✅ / ❌?
3. OCP-Klassen existieren ab der deklarierten Version? ✅ / ❌?

## ⚠️ Review-Gating Rule
> Wenn EINE "BLOCKING"-Frage nicht geprueft = **COMMIT ABLEHNEN**.  
> Sicherheits-Items 1&2 (CSRF, Input) + Mail-Items 1&2 **IMMER praefikelt haben**

## agents.md Policy:

Opencode-Agenten muessen:
1. Immer nach `git remote get-url origin` fragen — sicherstellen es zeigt auf `sherooo5/Appointments`
2. Vor ANYMERGE pruefen ob der Branch mit unserer Fork-Strategie kompatibel ist
3. Keine externen Code-Standards anstreben wenn sie konfligieren mir unserer eigenen Richtung
4. **Review-Gating: Alle Punkte aus der obigen Checklist mindestens 2x durchegangen**
