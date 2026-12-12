# Security findings: medium and low

Result of a security review of `n2n-web` (December 2026). The two high findings (CSRF bypass via GET dispatch, `X-Rewrite-URL` path override) are fixed and not listed here.

Paths are relative to `src/app/n2n/web/` unless stated otherwise. `n2n-impl-web-ui` and `n2n-impl-web-dispatch` are separate packages.

## Medium

### M1. Dispatch target encryption gives no integrity protection (fixed)

- **Status:** fixed. Requires the new releases of `n2n-util-crypt` and `n2n`.
- **Where:** `dispatch/target/build/DispatchTargetCoder.php`, formerly `dispatch/target/build/VarStoreCipherFactory.php` and `n2n-util-crypt` `Cipher`
- **Problem:** dispatch targets were encrypted with AES-256-CTR and no MAC. The key and IV were the same for every user and every request, so all codes shared one keystream. Plaintext (gzip-compressed JSON) could be changed by XOR without knowing the key.
- **Impact:** an attacker could read and forge dispatch targets (dispatch class, target items and their attributes).
- **Fix:**
  - **`n2n-web`:** `DispatchTargetCoder` uses `SymmetricCryptUtils` (AES-256-GCM) with a random nonce per code and the AAD `n2n-web-dispatch-target`. Codes use the compact format `nonce.tag.ciphertext`. The key comes from `KeyFactory`/`VarStoreKeyFactory` (`srv/n2n/crypt/dispatch-target-aes-256-gcm.key`); the old `.key`/`.iv` files are no longer used. Tampered or foreign codes are rejected with 400.
  - **`n2n-util-crypt`:** `SymmetricCryptUtils::decrypt()` rejects truncated GCM tags; OpenSSL accepted tags down to 1 byte, which made forging possible in about 256 attempts. `EncryptedSecret` holds raw bytes and got `toCompactString()`/`fromCompactString()`.
  - **`n2n`:** the default of `dispatch.target_crypt_algorithm` is now `aes-256-gcm`. Non-GCM algorithms are rejected with a `ConfigurationError`.
- **Upgrade notes:**
  - Apps that set `dispatch.target_crypt_algorithm = AES-256-CTR` in `app.ini` must remove it or change it to `aes-256-gcm`.
  - Forms already open in a browser when the update is deployed fail once with 400.
- **Remaining:** with `dispatch.target_crypt_enabled = false`, codes are neither encrypted nor authenticated, so the client can read and change them.

### M2. All managed properties can be set by a request (by design)

- **Status:** not a vulnerability. Every managed property of a Dispatchable is client input by design. Documented in `n2n-doc` (`src/02_core/06_forms.md`, "Every Managed Property Is User Input").
- **Where:** `dispatch/map/bind/ObjectMapper.php:36-41`, `dispatch/target/ObjectItem.php:38-59`, `dispatch/map/DispatchJob.php` (`bindObject`), `n2n-impl-web-dispatch` `SimplePropertyAdapter`
- **Behaviour:**
  - Binding runs for every managed property, not only for the fields the form rendered. A non-rendered `protected $role` with getter and setter can be set with `prop-role=admin`.
  - Managed properties missing from the request are set to empty values (the same mechanism that handles unchecked checkboxes).
  - Array properties accept arbitrary keys and any number of entries, limited by `max_input_vars`.
- **Why it's a trap:** without `AnnoDispProperties`, all non-static `public` and `protected` properties are managed. Developers often use `protected` for internal state.
- **Guidance for developers:**
  - Keep Dispatchables as pure input models. Don't put state there that the client must not control (IDs, roles, prices, ownership).
  - Use `private` properties or `AnnoDispProperties` to narrow what's managed.
  - Use `MappingDefinition::ignore()` for properties that only some dispatch methods may change.
  - Copy validated values into entities explicitly.

### M3. Host and scheme taken from client headers (fixed)

- **Status:** fixed. Requires the new releases of `n2n-util` (`ParseException`), the new `n2n-util-net` and `n2n`.
- **Where:** `http/VarsRequest.php`; also `n2n` `src/app/n2n/core/err/ExceptionHandler.php` (`buildUrlStr()`)
- **Problem:**
  - `X-Forwarded-Host` and `X-Forwarded-Proto` were trusted without any trusted-proxy check.
  - `Origin` overrode the scheme, even on HTTPS (`Origin: javascript://x` produced `javascript://` absolute URLs).
  - The Origin host check was inverted (`!hasHost()`), so the Origin host was never used. Fixing only that line would have let `Origin` control the host.
- **Impact:**
  - Poisoned absolute links (e.g. password-reset mails pointing to an attacker host).
  - A request could select a subsystem bound to another hostname (`HttpContext::determineSubsystemRule`).
  - Scheme downgrade, and `http://` or `javascript://` links stored in the response cache (scheme is not part of the cache key).
- **Fix:**
  - **`n2n-util-net` (new):** `IpAddress` and `Cidr` (IPv4/IPv6, with `create()` and `parse()`). `Cidr::contains()` also matches IPv4-mapped IPv6 addresses.
  - **`n2n`:** new `[web]` settings in `app.ini`:
    - `proxy.enabled` (default `false`)
    - `proxy.host_header_name` (default `X-FORWARDED-HOST`)
    - `proxy.protocol_header_name` (default `X-FORWARDED-PROTO`)
    - `proxy.trusted_addrs[]`: IPs or CIDRs of the proxies (default: not set)
  - **`n2n-web`:** `VarsRequest` takes host and scheme from the proxy headers only if the proxy is enabled and `REMOTE_ADDR` is in `proxy.trusted_addrs` (`ProxyConfig`, `VarsRequest::isFromTrustedProxy()`). Only the first value of a list is used, and the protocol must be `http` or `https`. `Origin` is no longer used for host or scheme.
  - **`n2n` `ExceptionHandler`:** the URL in error logs is built from `HTTP_HOST`/`SERVER_NAME` and `REQUEST_SCHEME`/`HTTPS` only; the non-existent `$this->serverVars` is gone. Forwarded headers still appear in the logged server vars.
- **Upgrade notes:**
  - Apps behind a reverse proxy (or with HTTPS terminated by a proxy) must set `proxy.enabled = true` and `proxy.trusted_addrs[]`. Without that, generated absolute URLs use the backend host and scheme.
  - Projects that relied on `Origin` (added in 3ced7d7, probably for an SPA dev or frontend server proxying API calls) must let the proxy send `X-Forwarded-Host`/`X-Forwarded-Proto` (Angular dev proxy: `xfwd: true`) and configure the proxy settings.
- **Remaining:** if `proxy.enabled = true` and `proxy.trusted_addrs` is not set, the headers of every request are trusted, so every client can set host and scheme again. Only use this if the app can't be reached except through the proxy.

### M4. Open redirect in `redirectToReferer()`

- **Where:** `http/controller/impl/ControllingUtils.php:495-499`, exposed via `ControllingUtilsTrait.php:345`
- **Problem:** redirects to the raw `Referer` header without checking it belongs to the own site.
- **Impact:** an external page links to an endpoint that ends in `redirectToReferer()`, and the site redirects back to the attacker. Useful for phishing and for leaking tokens appended to the redirect.
- **Fix:** only redirect if the Referer has the same origin as the request, otherwise fall back to a given default URL.

### M5. Response cache served before filters, with a too-narrow key

- **Where:** `http/controller/ControllingPlan.php` (`sendCachedPayload()` before filter and main controllers), `http/ManagedResponse.php:427-457`, `http/cache/ResponseCacheId.php`
- **Problem:** the cache key is only method + host + path (+ query, if `includedQueryParamNames` is set). It ignores session, locale, `Accept` and scheme. Cached responses are served before filter controllers run.
- **Impact:**
  - A page cached while a user was logged in is served to everyone, and auth checks in filters are skipped.
  - One request with `Accept-Language: xx` decides the cached language for all users. `Accept`-negotiated responses are affected the same way.
  - With the default `includedQueryParamNames = null`, all query variants share one entry.
  - Cached headers (incl. CSP nonces) are replayed as they are.
- **Fix:** document clearly that response caching is for public content only, or add session/locale/scheme to the key and run access filters before serving from cache.

### M6. `FilePayload` serves files inline without `nosniff` (fixed)

- **Status:** fixed in `n2n-web`.
- **Where:** `http/payload/impl/FilePayload.php` (also used by `FsPathPayload`, `sendFile()`, `sendFsPath()`)
- **Problem:** files were served inline by default (`attachment = false`), the content type came from the file extension, and no `X-Content-Type-Options: nosniff` was set anywhere.
- **Impact:** an uploaded `.html` or `.svg` file served through `FilePayload`/`FsPathPayload` ran as script on the own origin (stored XSS). Rocket's `SiFileScrController::doFile()` serves uploaded files inline, so this affected the Rocket admin origin.
- **Fix:**
  - `FilePayload` always sends `X-Content-Type-Options: nosniff` and `Content-Security-Policy: sandbox`, inline and as attachment. Files opened directly in the browser are displayed, but scripts don't run and the document gets an opaque origin. Subresources (`<img>`, `<link>`, `<script>`) are not affected by the CSP header.
  - The CSP model knows the `sandbox` directive (`PolicyDirective::SANDBOX`), so merging an app CSP into a response keeps `sandbox` instead of failing with `InvalidCspException`. `Policy::__toString()` prints directives without sources without a trailing space.
- **Upgrade notes:**
  - HTML with JavaScript served through `sendFile()`/`sendFsPath()` (e.g. an SPA `index.html`) no longer runs its scripts. Serve such files directly by the web server or as a view.
  - Files without a known extension get `application/octet-stream`; with `nosniff` browsers refuse them as `<script>` or stylesheet.
- **Remaining:**
  - Inline PDFs still need to be tested in Chrome and Firefox. If they don't display in a sandboxed document, exempt `application/pdf` from `sandbox`.
  - The attachment filename is inserted into `Content-Disposition` without escaping; special characters throw `NotYetImplementedException` (RFC 5987 encoding missing).

### M7. Link helpers accept `javascript:` URLs

- **Where:** `ui/view/View.php:843` (`buildUrlStr`), `http/nav/UrlBuilder.php:49-51`; `n2n-impl-web-ui` `HtmlBuilder::getLinkStart`
- **Problem:** string URLs are passed through unchanged. The href is HTML-escaped, but the scheme is never checked.
- **Impact:** `$html->link($user->website)` with a stored value `javascript:alert(1)` is stored XSS.
- **Fix:** reject or neutralise `javascript:`, `vbscript:` and `data:` schemes in link helpers, or offer a safe-URL variant.

## Low

### L1. Encoded slashes reach controllers

- **Where:** `n2n-util` `uri/Path.php:112, 404`
- **Problem:** path segments are URL-decoded without dot-segment normalisation. `/file/..%2F..%2Fetc%2Fpasswd` arrives as one parameter `../../etc/passwd`.
- **Impact:** any controller that maps a path parameter to a file path is open to traversal.
- **Fix:** reject segments containing `/` (or `..`) after decoding, or document it clearly.

### L2. No size limit on request bodies

- **Where:** `ext/WebN2nExtension.php` (`IoUtils::getContents('php://input')`)
- **Problem:** the whole request body is read into memory on every request before routing. Non-form bodies (e.g. PUT, JSON) are not limited by `post_max_size`.
- **Impact:** memory exhaustion per request.
- **Fix:** read the body lazily, and add a configurable size limit.

### L3. Unknown HTTP methods are treated as GET

- **Where:** `http/VarsRequest.php:150-154`
- **Problem:** an unknown method falls back to GET. `doX()` methods accept all methods unless annotated.
- **Impact:** e.g. `FOO /x` runs GET handlers. Can confuse method-based rules in proxies or WAFs.
- **Fix:** answer unknown methods with 405 or 501.

### L4. View cache key holds only view name and characteristics

- **Where:** `ui/ViewFactory.php:63-75, 199-201`, `ui/view/ViewCacheStore.php`
- **Problem:** locale, user, session and subsystem are not part of the key. The `cacheInterval` of `ViewCacheControl` is never passed to `store()`, so entries never expire.
- **Impact:** a cached view with per-user content (incl. form CSRF tokens) is served to other users and stays stale until the cache is cleared.
- **Fix:** pass `cacheInterval` to the store. Document that cached views must not contain per-user data, or add session/locale to the key.

### L5. HTML attribute names are not validated

- **Where:** `n2n-impl-web-ui` `HtmlElement::buildAttrsHtml` (lines 142-145)
- **Problem:** attribute names only go through `htmlspecialchars`, which doesn't escape spaces or `=`. Numeric keys emit the value as a bare attribute.
- **Impact:** only when attacker data reaches attribute keys: `['x onmouseover=alert(1) y' => '']` injects an event handler.
- **Fix:** whitelist attribute names with `/^[a-zA-Z_:][-a-zA-Z0-9_:.]*$/`.

### L6. `View::out()` vs. `HtmlBuilder::out()`

- **Where:** `ui/view/View.php:730-747`
- **Problem:** `$view->out($x)` prints raw, `$html->out($x)` escapes. Easy to mix up in templates.
- **Fix:** rename the raw variant or document it prominently.

### L7. CSP: `'unsafe-inline'` silently removes nonces and hashes; sources can inject directives

- **Where:** `http/csp/Policy.php` (`__toString`), `http/csp/PolicySource.php`
- **Problem:** when a directive contains `'unsafe-inline'`, all nonce and hash sources are removed from it. One component adding `'unsafe-inline'` through `append()` disables nonce/hash protection for that directive. `PolicySource` validation allows `;` and `,`, so a URL source containing `;` can inject extra directives.
- **Fix:** warn or throw when `'unsafe-inline'` is combined with nonces/hashes. Reject `;` and `,` in sources.

### L8. Dynamic dispatch model cache keyed by `spl_object_id`

- **Where:** `dispatch/model/DispatchModelManager.php:52-60`
- **Problem:** models of `DynamicDispatchable` objects are cached by object id and never removed. A new object that gets the id of a freed one reuses the old model and its property set.
- **Impact:** correctness bug. Could in theory bind properties from another mag set; no concrete exploit found.
- **Fix:** use a `WeakMap`.

### L9. Silent type coercion in `IntProperty`

- **Where:** `n2n-impl-web-dispatch` `IntProperty::convertRawToMapValue`
- **Problem:** uses `(int)`, so `"abc"` becomes `0` and `"1e9"` becomes `1000000000` without a binding error. Validators see the converted value.
- **Fix:** validate the raw value (e.g. `filter_var(..., FILTER_VALIDATE_INT)`) and report a binding error.

### L10. Malformed form values cause 500s in `n2n-impl-web-dispatch`

- **Where:** `SimplePropertyAdapter.php:67-68`, `FileProperty.php:107`
- **Problem:** `prop-name[]=x` on a scalar property calls `strlen()` on an array (`TypeError`). `opt-<files>[<key>][keepFile]=1` without an upload calls the nonexistent `$propertyItem->getOption()` (fatal `Error`).
- **Fix:** check types before use, and fix the method call.

### L11. Dev error page loads jQuery 2.1.4

- **Where:** `view/errorpages/500Dev.html.php:37`
- **Problem:** jQuery 2.1.4 has known XSS CVEs. Only used in development mode.
- **Fix:** update or remove jQuery.

### L12. Tokens in GET form URLs

- **Problem:** since the CSRF fix, GET forms carry the CSRF token inside the dispatch target in the URL, where it can end up in browser history, server logs and `Referer` headers.
- **Fix:** use POST for forms that change data.

## Already fixed during the review

- CSRF token comparison now uses `hash_equals` (`http/controller/CsrfTokenVerifier.php`).
- A malformed `dispatch-target` (undecodable or array) now gives 400 instead of 500 (`ControllingPlan::execute()`, `DispatchTargetExtractor`).
