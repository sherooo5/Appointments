# agents.md — Appointment Fork Konfiguration

## WICHTIG: Divergenter Fork
Dieses Repo ist abgekoppelt von SergeMosin/Appointments.
Wir verfolgen einen selbständigen Entwick-lungszweig mit 17+ eigenen Commits.

## Push-Richtlinie
- **IMMER** nach `origin` (= `sherooo5/Appointments`) pushen
- **NIEMALS** direkt nach upstream (`SergeyMosin/Apointments`) 
- `upstream` dient nur zum read-only fetch
- Branch-Namen bleiben feature-spezifisch (prefix: `dev/`, `feat/`, `fix/`)

## Nextcloud App Kontext (IMMER beachten)

Dieses Plugin ist keine eigenstaendige Website sondern ein **Nextcloud-Core-Plugin**:

### Architektur-Pflicht
1. Controller duerfen KEINE Business-Logic enthalten — alles in Services (`lib/Service/`)
2. Services duerfen KEINE Entity-Konstrukte direkt instanziieren — immer via Repository/Mapper
3. No raw DB queries über QueryBuilder oder Entity + Mapper
4. Events/Listener im `Listener/` Ordner, nie inline ausgeloesst

### Security-Blocker (IMMER checken vor Commit)
1. **CSRF-Token** bei ALLEN POST/PUT/DELETE requests ✅/❌? — BLOCKING!
2. **Input-Sanitization** via Nextcloud Validator ✅/❓? — BLOCKING!
3. **Output-Escaping** ueber `OC_Util::sanitizeHTML` ✅/❌? 
4. Keine hard-coded Pfade — immer `$this->config->getAppData()` oder `OC::$SERVERROOT`
5. User-ID aus Token/Session validiert, nicht aus Request-Params

### Nextcloud Core Integration (nie umgehen)
1. Mail **IMMER** via `IMailer` — KEIN eigener SMTP-Client ✅/❌? ← BLOCKING!
2. `setHtmlBody()` mit PlainText-Fallback für HTML-Templates ✅/❓? ← BLOCKING!
3. html_body-Wert NICHT null/leer wenn Template HTML ist? ✅/❔ ← BLOCKING!
4. CalDAV/CardDAV via `OCP\DAV` APIs — keine eigenen Implementierungen
5. Notifications via `INotificationManager` — keine Custom-APIs

### Coding-Standards
1. PSR-12 ✅ / ❌?
2. Namespace: `OCA\Appointments\[Subdir]` ✅ / ❌?
3. `OCP\*` Interfaces statt konkreter Implementierungen ✅ / ❖?
4. Dependency Injection via Constructor Typ-Hinting ✅/❌?

### Version Compatibility (info.xml prüfen)
1. info.xml min-version aktuell und korrekt? ✅❡? (aktuell: 28)
2. Breaking API-Calls ohne Polyfill? ✅❘?
3. OCP-Klassen existieren ab der deklarierten Version? ✅/❓?

### Review-Gating Rule
> **Wenn EINE "BLOCKING" Frage nicht geprüft wurde → COMMIT ABLEHNEN!**  
> Sicherheits-Items (CSRF, Input) + Mail-Items (IMailer, setHtmlBody, html_body) sind BLOCKING.

## Code-Richtlinie
- Eigenständige Entwicklung ohne SergeyMosin's Coding-Standards zu erzwingen
- eigene Konventionen gelten primär
- Keine blinden PRs an upstream erstellen!
