# Security audit: 30 findings

- Findings 30 (critical 0, high 1, medium 15, low 14). Primitives 0. Facts for the owners 1. Refuted and not security 1.
- Commit `f55b443f3aa2f2e5e04f7844cd3018a33f9142db`. Model not recorded. Skill `095116d14429`.
- Steps: unit review (35 of 35 units); second check; cross-unit pass; lifecycle pass; variant search; dependency check.
- Not run: cross-unit pass, round 2; entry-point pass; history lens; dependency reachability; dependency parsers.
- Lenses: companion sections in 22 of 35 unit packets; stated invariants: 8 in round 1.
- Location check against the checkout: 29 ok, 1 soft, 0 bad.
- Each finding is a source claim of a model; the second check is a model too. Read the code at the cited line before you act.
- For important code, run the audit again into another directory and merge: `final-report.cjs --out <this dir> --also <other dir>`.

## Findings

### 1. Cross-tenant staff account deactivation via unverified userId in hapusStaf

high · confidence high · second check: confirmed · `app/Livewire/Pengaturan/Usaha.php:480` · unit review · F-41e31441e7

- Attacker: An authenticated PemilikUsaha \(or SuperAdmin with an Usaha\) who controls the userId argument passed to the Livewire hapusStaf action.
- Path: app/Livewire/Pengaturan/Usaha.php:473 hapusStaf\(int $userId\) -&gt; :478 $usaha-&gt;stafs\(\)-&gt;detach\($userId\) \(returns 0 without error if not attached\) -&gt; :480 User::find\($userId\) \(global lookup without tenant scope\) -&gt; :481-485 $staf-&gt;update\(\['usaha\_aktif\_id' =&gt; null, 'is\_active' =&gt; false\]\).
- Missing control: Verification that $userId is an attached staff member of $usaha before looking up and deactivating the User record.
- Impact: Any PemilikUsaha can deactivate and clear usaha\_aktif\_id for any Staf account belonging to another tenant by passing sequential user IDs.
- Fix: Resolve the staff user through $staf = $usaha-&gt;stafs\(\)-&gt;findOrFail\($userId\); before detaching and deactivating the account.
- Second check: confirmed. hapusStaf\(\) calls detach\($userId\) which silently returns 0 if not attached, then globally looks up User::find\($userId\) and sets is\_active = false and usaha\_aktif\_id = null without verifying tenant membership. (`app/Livewire/Pengaturan/Usaha.php:473-486`) Gain: Can deactivate \(is\_active = false\) and clear usaha\_aktif\_id for any Staf user belonging to another tenant by passing arbitrary user IDs.. Blast radius: other-tenants.

### 2. Uncaught per-schedule exception in ProsesInvoiceBerulang aborts recurring invoices for all tenants

medium · confidence high · second check: confirmed · `app/Console/Commands/ProsesInvoiceBerulang.php:30` · unit review · F-631c0a86c7

- Attacker: An authenticated tenant \(Pemilik Usaha or Staf\) who creates or updates an InvoiceBerulang schedule with extreme item quantities/prices or an invalid template\_invoice string.
- Path: app/Livewire/Invoice/Berulang.php:106-135 stores items\_json \(no max count, no max on jumlah/harga\_satuan\) and unvalidated template\_invoice -&gt; app/Console/Commands/ProsesInvoiceBerulang.php:23-26 loads all active due schedules across all tenants -&gt; app/Console/Commands/ProsesInvoiceBerulang.php:30-113 loops without try/catch -&gt; app/Console/Commands/ProsesInvoiceBerulang.php:45-50 \(HitungInvoice::hitung\) or 55-96 \(Invoice::create\) throws InvalidArgumentException or QueryException.
- Missing control: Per-schedule exception isolation \(try/catch\) and chunked iteration \(chunkById\) in ProsesInvoiceBerulang::handle\(\).
- Impact: A single tenant's malformed or overflowing recurring invoice schedule crashes the scheduled invoice:proses-berulang command and prevents all subsequent tenants' due recurring invoices from being generated.
- Fix: Wrap each schedule's DB::transaction block in ProsesInvoiceBerulang::handle\(\) in a try/catch \(\\Throwable $e\) that logs the error with the schedule ID and continues processing remaining schedules, and iterate using chunkById\(\) instead of get\(\).
- Second check: confirmed. Berulang::simpan\(\) omits upper bounds on item quantities/prices and does not validate template\_invoice, while ProsesInvoiceBerulang::handle\(\) iterates all tenants' due schedules in a single loop with no try/catch around each schedule. (`app/Console/Commands/ProsesInvoiceBerulang.php:30-113`) Gain: Can crash the shared invoice:proses-berulang Artisan command via extreme item quantities/prices or an unvalidated template\_invoice string, aborting recurring invoice generation for all subsequent tenants.. Blast radius: other-tenants.

### 3. Permanent IP ban triggered by unauthenticated GET requests

medium · confidence high · second check: confirmed · `app/Http/Middleware/KeamananAplikasi.php:71` · unit review · F-bde4e8f11b

- Attacker: External attacker who can induce a victim or administrator's browser to issue a GET request \(e.g., via an embedded image, iframe, or link\)
- Path: Victim browser sends GET request with ?&lt;script or path containing 'pma' -&gt; KeamananAplikasi::handle\(\) \(app/Http/Middleware/KeamananAplikasi.php:70-71\) -&gt; deteksiAncaman\(\) \(lines 92-127\) matches substring -&gt; BannedIp::ban\($ip, ...\) \(line 71\) permanently blocks the IP in responsIpDiblokir\(\) \(lines 66-68\)
- Missing control: Permanent IP banning is triggered on any GET request without CSRF/intent verification, rate threshold, or expiration, and uses broad substring matching
- Impact: An attacker can permanently lock out a targeted user, administrator, or an entire shared NAT/corporate IP address from accessing the application until manually unbanned
- Fix: Do not permanently ban IPs on single GET requests; require a rate threshold or temporary TTL for automated blocks, and avoid banning on generic query/path substrings
- Second check: confirmed. KeamananAplikasi runs globally on all requests and calls BannedIp::ban\(\) with no expiration on any GET request matching broad path or query substrings without CSRF or rate-threshold checks. (`app/Http/Middleware/KeamananAplikasi.php:70-71`) Gain: Permanently bans the victim user's, administrator's, or shared NAT's IP address from accessing the entire application.. Blast radius: other-users.

### 4. Staff accounts retain access to business data after owner is deactivated

medium · confidence high · second check: confirmed · `app/Http/Middleware/PastikanAktif.php:17` · cross-unit pass · X-ecaa4f4146

- Attacker: An active Staf user whose PemilikUsaha account has been deactivated by a Super Admin
- Path: app/Livewire/Admin/Panel.php:116,262 -&gt; app/Http/Middleware/PastikanAktif.php:17 -&gt; app/Models/User.php:59 -&gt; routes/web.php:92
- Missing control: PastikanAktif only checks $user-&gt;is\_active and User::getRelationValue\('usaha'\) does not verify that the business owner \($usaha-&gt;user-&gt;is\_active\) is active, unlike PublikInvoiceController.php:93 and ProsesInvoiceBerulang.php:34.
- Impact: Staff users of a deactivated business owner can continue logging in and accessing or modifying the deactivated business's invoices, clients, and quotations.
- Fix: In PastikanAktif::handle\(\), also log out and block Staf users when $user-&gt;isStaf\(\) and \! $user-&gt;usaha?-&gt;user?-&gt;is\_active.
- Second check: confirmed. PastikanAktif::handle and Login::masuk only check $user-&gt;is\_active, and User::getRelationValue\('usaha'\) returns the linked Usaha for Staf users without verifying $usaha-&gt;user-&gt;is\_active, unlike PublikInvoiceController::cariInvoicePublik and ProsesInvoiceBerulang::handle. (`app/Http/Middleware/PastikanAktif.php:17, app/Models/User.php:61-63, app/Livewire/Admin/Panel.php:116,262`) Gain: After the Super Admin deactivates the PemilikUsaha account, the Staf user can still log in and continue accessing and modifying the deactivated business's data.. Blast radius: other-users.

### 5. CSV formula injection in user list export

medium · confidence high · second check: confirmed · `app/Livewire/Admin/Panel.php:330` · unit review · F-04ed614747

- Attacker: Authenticated PemilikUsaha controlling their user name or business name \(nama\_usaha\)
- Path: PemilikUsaha sets name or nama\_usaha starting with =, +, -, or @​ -&gt; Admin\\Panel::eksporCsv\(\) \(app/Livewire/Admin/Panel.php:326,330-338\) writes UTF-8 BOM and raw $row-&gt;name and $row-&gt;usaha?-&gt;nama\_usaha via fputcsv\(\)
- Missing control: No neutralization of leading formula characters \(=, +, -, @​, \\t, \\r\) before writing user-controlled strings to CSV
- Impact: When a Super Admin exports and opens the user list CSV in Excel or LibreOffice, attacker-controlled formulas execute on the administrator's workstation
- Fix: Sanitize every exported cell in eksporCsv\(\) by prefixing values that start with =, +, -, @​, \\t, or \\r with a single quote \('\) before passing them to fputcsv\(\)
- Second check: confirmed. Admin\\Panel::eksporCsv\(\) writes a UTF-8 BOM and raw $row-&gt;name and $row-&gt;usaha?-&gt;nama\_usaha values via fputcsv\(\) without neutralizing leading formula characters \(=, +, -, @​, \\t, \\r\). (`app/Livewire/Admin/Panel.php:330-338`) Gain: Injects spreadsheet formulas into the user list CSV exported by a Super Admin.. Blast radius: other-users.

### 6. CSV formula injection in visitor log export

medium · confidence high · second check: confirmed · `app/Livewire/Admin/Visitor.php:96` · unit review · F-a55496813d

- Attacker: Unauthenticated visitor controlling the HTTP User-Agent header or request path
- Path: GET request with User-Agent or path starting with =, +, -, or @​ -&gt; CatatVisitor::handle\(\) \(app/Http/Middleware/CatatVisitor.php:23-37\) stores raw values in VisitorLog -&gt; Admin\\Visitor::eksporCsv\(\) \(app/Livewire/Admin/Visitor.php:81,96-105\) writes UTF-8 BOM and unescaped fields via fputcsv\(\)
- Missing control: No neutralization or prefixing \(e.g., prepending a single quote or tab\) for cell values starting with formula characters \(=, +, -, @​, \\t, \\r\) before writing to CSV
- Impact: When a Super Admin exports and opens the visitor log CSV in Excel or LibreOffice, attacker-controlled formulas execute on the administrator's workstation
- Fix: Sanitize every exported cell in eksporCsv\(\) by prefixing values that start with =, +, -, @​, \\t, or \\r with a single quote \('\) before passing them to fputcsv\(\)
- Second check: confirmed. CatatVisitor stores raw User-Agent headers in VisitorLog and Admin\\Visitor::eksporCsv\(\) writes a UTF-8 BOM and raw $log-&gt;user\_agent values via fputcsv\(\) without neutralizing leading formula characters. (`app/Livewire/Admin/Visitor.php:96-105`) Gain: Injects spreadsheet formulas via User-Agent into the visitor log CSV exported by a Super Admin.. Blast radius: other-users.

### 7. Active database sessions remain valid after password reset

medium · confidence high · second check: confirmed · `app/Livewire/Auth/LupaPassword.php:117` · lifecycle pass · X-7c27c908f1

- Attacker: An attacker who already holds a valid session cookie for a victim's account \(for example from a shared device or prior session theft\).
- Path: attacker holds session cookie -&gt; session stored in sessions table via config/session.php:17 \(driver=database\) -&gt; victim resets password via LupaPassword::resetDenganOtp \(app/Livewire/Auth/LupaPassword.php:117-123\) or ResetPassword::resetKataSandi \(app/Livewire/Auth/ResetPassword.php:68-75,80-90\) -&gt; remember\_token is rotated but sessions table rows for user\_id are never deleted and no PasswordReset listener exists in app/Providers/AppServiceProvider.php -&gt; attacker continues accessing routes under auth+aktif \(routes/web.php:71\)
- Missing control: Neither LupaPassword::resetDenganOtp nor ResetPassword::resetKataSandi \(nor any PasswordReset event listener\) invalidates or deletes existing active rows in the sessions table for the user's ID.
- Impact: An attacker with an existing session retains authenticated access to the victim's account and business data even after the victim completes a password reset.
- Fix: Delete all existing rows in the sessions table for the reset user \(DB::table\(config\('session.table', 'sessions'\)\)-&gt;where\('user\_id', $user-&gt;id\)-&gt;delete\(\)\) in both LupaPassword::resetDenganOtp and ResetPassword::resetKataSandi \(or in a PasswordReset event listener\).
- Second check: confirmed. The application uses the database session driver \(config/session.php:17\) without AuthenticateSession in bootstrap/app.php, and neither LupaPassword::resetDenganOtp nor ResetPassword::resetKataSandi \(nor any PasswordReset listener in AppServiceProvider\) deletes existing sessions rows for the user on password reset. (`app/Livewire/Auth/LupaPassword.php:117-123`) Gain: The attacker retains authenticated access to the victim's account and business data even after the victim completes a password reset.. Blast radius: other-users.

### 8. Active database sessions remain valid after password reset in ResetPassword

medium · confidence high · second check: confirmed · `app/Livewire/Auth/ResetPassword.php:61` · variant search · X-2b5b15bee0

- Attacker: A party holding a previously compromised session cookie for the victim's account.
- Path: app/Livewire/Auth/ResetPassword.php:34 resetKataSandi\(\) -&gt; :61-68 \(OTP token branch\) or :74-83 \(Password::reset broker branch\) updates password and remember\_token and dispatches PasswordReset\($user\) without deleting the user's rows from the sessions table \(config/session.php:21 defaults to database driver\) and without AuthenticateSession middleware in bootstrap/app.php:17-27 or any PasswordReset listener in app/Providers/AppServiceProvider.php:16-44.
- Missing control: Invalidation of existing database sessions for the user \(and/or AuthenticateSession middleware\) upon password reset.
- Impact: An attacker with a previously compromised session cookie retains authenticated access to the victim's account after the victim resets their password via the reset-password link.
- Fix: Delete all rows in the sessions table for $user-&gt;id \(e.g. DB::table\(config\('session.table', 'sessions'\)\)-&gt;where\('user\_id', $user-&gt;id\)-&gt;delete\(\)\) in both branches of ResetPassword::resetKataSandi\(\) \(or in a PasswordReset event listener\), and enable Illuminate\\Session\\Middleware\\AuthenticateSession.
- Second check: confirmed. ResetPassword::resetKataSandi\(\) updates password and remember\_token and dispatches PasswordReset\($user\) in both the OTP and Password::reset branches without deleting the user's rows from the database sessions table, and neither AuthenticateSession middleware nor a PasswordReset listener is registered. (`app/Livewire/Auth/ResetPassword.php:61`) Gain: The attacker's existing database session remains valid after the victim resets their password, allowing continued authenticated access to the victim's account.. Blast radius: other-users.

### 9. CSV formula injection in invoice list export

medium · confidence high · second check: confirmed · `app/Livewire/Invoice/Daftar.php:372` · variant search · X-3a6cfdd0ee

- Attacker: Authenticated Staf within the same business controlling a client's nama \(via Klien creation/update or Invoice snapshot\_klien\)
- Path: Staf creates or updates a Klien with nama starting with =, +, -, @​, \\t, or \\r \(app/Livewire/Klien/Index.php:130-156, authorized by app/Policies/KlienPolicy.php:15-23\) -&gt; Invoice\\Daftar::eksporCsv\(\) \(app/Livewire/Invoice/Daftar.php:346,353,372-376\) writes UTF-8 BOM and raw $inv-&gt;namaKlienTampil\(\) \(app/Models/Invoice.php:150-157\) via fputcsv\(\)
- Missing control: No neutralization of leading formula characters \(=, +, -, @​, \\t, \\r\) before writing user-controlled strings to CSV in eksporCsv\(\)
- Impact: When the business owner \(PemilikUsaha\) exports the invoice list CSV and opens it in Excel or LibreOffice, attacker-controlled formulas execute on the owner's workstation
- Fix: Sanitize every exported string cell in eksporCsv\(\) by prefixing values that start with =, +, -, @​, \\t, or \\r with a single quote \('\) before passing them to fputcsv\(\)
- Second check: confirmed. KlienPolicy allows Staf in the same usaha\_id to create and update Klien.nama with only string/max:255 validation, and Invoice\\Daftar::eksporCsv\(\) writes namaKlienTampil\(\) directly to fputcsv\(\) with a UTF-8 BOM and no formula-prefix neutralization. (`app/Livewire/Invoice/Daftar.php:372`) Gain: Staf can inject spreadsheet formulas \(leading =, +, -, @​, tab, or carriage return\) into a client's nama so that they execute on another user's \(e.g., PemilikUsaha's\) workstation when that user exports and opens the CSV.. Blast radius: other-users.

### 10. Client-controlled ttdExistingPath allows arbitrary storage path reference on invoice

medium · confidence high · second check: confirmed · `app/Livewire/Invoice/Form.php:65` · unit review · F-4514aba8ba

- Attacker: Authenticated Pemilik Usaha or Staf who can create or update an invoice, controlling the unlocked Livewire public property ttdExistingPath and modeTtd.
- Path: ttdExistingPath \(app/Livewire/Invoice/Form.php:65\) + modeTtd='default' -&gt; prosesTandaTangan\(\) \(app/Livewire/Invoice/Form.php:410-414\) returns $this-&gt;ttdExistingPath unvalidated -&gt; simpanInvoice\(\) \(app/Livewire/Invoice/Form.php:323\) persists $invoice-&gt;ttd\_path -&gt; PDF template \(resources/views/pdf/invoice.blade.php:42\) passes storage\_path\('app/public/' . $invoice-&gt;ttd\_path\) to file\_exists\(\) and DomPDF, and public view renders asset\('storage/' . $invoice-&gt;ttd\_path\).
- Missing control: Locking $ttdExistingPath with \#\[Locked\] or validating that the path belongs to the current invoice or the user's Usaha before saving.
- Impact: An attacker can reference another tenant's files under storage/app/public/ \(such as signatures or transfer proofs\) or traverse outside app/public during PDF rendering.
- Fix: Add \#\[Locked\] to $ttdExistingPath in app/Livewire/Invoice/Form.php and in prosesTandaTangan\(\) only use the server-side $invoice-&gt;ttd\_path or $usaha-&gt;ttd\_path.
- Second check: confirmed. ttdExistingPath is an unlocked public Livewire property returned unvalidated by prosesTandaTangan\(\) and persisted to invoice-&gt;ttd\_path, then concatenated into storage\_path\('app/public/' . $invoice-&gt;ttd\_path\) in PDF rendering. (`app/Livewire/Invoice/Form.php:65,410-414`) Gain: Can set invoice-&gt;ttd\_path to an arbitrary relative path under storage/app/public/ \(or traverse with ../\) for DomPDF file\_exists/image rendering and public HTML asset rendering.. Blast radius: other-tenants.

### 11. Missing session invalidation on password change in ubahKataSandi

medium · confidence high · second check: confirmed · `app/Livewire/Pengaturan/Akun.php:86` · unit review · F-142a6dd9a2

- Attacker: A party holding a previously compromised session cookie or remember\_token for the victim's account.
- Path: app/Livewire/Pengaturan/Akun.php:70 ubahKataSandi\(\) -&gt; :75-78 validates current\_password and password -&gt; :86-88 $user-&gt;update\(\['password' =&gt; Hash::make\($validated\['password'\]\)\]\) without regenerating the session, rotating remember\_token, or invalidating other sessions \(and bootstrap/app.php has no AuthenticateSession middleware\).
- Missing control: Session ID regeneration, remember\_token rotation, and invalidation of other active sessions upon password change.
- Impact: Existing attacker-held sessions or remember-me cookies remain valid after the user changes their password.
- Fix: Call session\(\)-&gt;regenerate\(\), rotate remember\_token, and invoke Auth::logoutOtherDevices\($validated\['password'\]\) with AuthenticateSession middleware enabled.
- Second check: confirmed. Pengaturan\\Akun::ubahKataSandi\(\) updates the password hash without regenerating the session ID, rotating remember\_token, or invalidating other sessions, and AuthenticateSession middleware is not configured. (`app/Livewire/Pengaturan/Akun.php:86-88`) Gain: Retains authenticated access after the victim changes their password.. Blast radius: other-users.

### 12. Staf can delete recurring invoice schedules due to missing role check in InvoiceBerulangPolicy

medium · confidence high · second check: confirmed · `app/Policies/InvoiceBerulangPolicy.php:22` · unit review · F-446f3cf10e

- Attacker: Authenticated Staf user belonging to an Usaha, controlling the schedule id parameter in Livewire actions
- Path: Staf invokes bukaModalHapus\($id\) or konfirmasiHapus\(\) in app/Livewire/Invoice/Berulang.php:240-254 -&gt; calls $this-&gt;authorize\('delete', $jadwal\) at app/Livewire/Invoice/Berulang.php:243,251 -&gt; InvoiceBerulangPolicy::delete\(\) at app/Policies/InvoiceBerulangPolicy.php:20-23 only checks $user-&gt;usaha?-&gt;id === $jadwal-&gt;usaha\_id -&gt; $jadwal-&gt;delete\(\) at app/Livewire/Invoice/Berulang.php:252
- Missing control: InvoiceBerulangPolicy::delete\(\) omits the \! $user-&gt;isStaf\(\) check that sibling policies \(InvoicePolicy::delete at app/Policies/InvoicePolicy.php:30, KlienPolicy::delete at app/Policies/KlienPolicy.php:27, PenawaranPolicy::delete at app/Policies/PenawaranPolicy.php:22, PengeluaranPolicy::delete at app/Policies/PengeluaranPolicy.php:22, SuratJalanPolicy::delete at app/Policies/SuratJalanPolicy.php:22\) enforce.
- Impact: A Staf user can delete recurring invoice schedules belonging to their assigned Usaha.
- Fix: Require \! $user-&gt;isStaf\(\) in InvoiceBerulangPolicy::delete\(\): return \! $user-&gt;isStaf\(\) &amp;&amp; $user-&gt;usaha?-&gt;id === $jadwal-&gt;usaha\_id;
- Second check: confirmed. InvoiceBerulangPolicy::delete\(\) only checks $user-&gt;usaha?-&gt;id === $jadwal-&gt;usaha\_id and omits the \! $user-&gt;isStaf\(\) check enforced by sibling policies. (`app/Policies/InvoiceBerulangPolicy.php:20-23`) Gain: Can delete recurring invoice schedules belonging to their assigned Usaha.. Blast radius: other-users.

### 13. Staf can delete products and services due to missing role check in ProdukPolicy

medium · confidence high · second check: confirmed · `app/Policies/ProdukPolicy.php:22` · unit review · F-5104c32bfa

- Attacker: Authenticated Staf user belonging to an Usaha, controlling the product id parameter in Livewire actions
- Path: Staf invokes bukaModalHapus\($id\) or konfirmasiHapus\(\) in app/Livewire/Produk/Index.php:111-125 -&gt; calls $this-&gt;authorize\('delete', $produk\) at app/Livewire/Produk/Index.php:114,122 -&gt; ProdukPolicy::delete\(\) at app/Policies/ProdukPolicy.php:20-23 only checks $user-&gt;usaha?-&gt;id === $produk-&gt;usaha\_id -&gt; $produk-&gt;delete\(\) at app/Livewire/Produk/Index.php:123
- Missing control: ProdukPolicy::delete\(\) omits the \! $user-&gt;isStaf\(\) check enforced by sibling resource policies \(InvoicePolicy::delete, KlienPolicy::delete, PenawaranPolicy::delete, PengeluaranPolicy::delete, SuratJalanPolicy::delete\).
- Impact: A Staf user can delete products or services belonging to their assigned Usaha.
- Fix: Require \! $user-&gt;isStaf\(\) in ProdukPolicy::delete\(\): return \! $user-&gt;isStaf\(\) &amp;&amp; $user-&gt;usaha?-&gt;id === $produk-&gt;usaha\_id;
- Second check: confirmed. ProdukPolicy::delete\(\) only checks $user-&gt;usaha?-&gt;id === $produk-&gt;usaha\_id and omits the \! $user-&gt;isStaf\(\) check enforced by sibling policies. (`app/Policies/ProdukPolicy.php:20-23`) Gain: Can delete products and services belonging to their assigned Usaha.. Blast radius: other-users.

### 14. Deactivated users retain Livewire action access via /livewire/update

medium · confidence high · second check: confirmed · `app/Providers/AppServiceProvider.php:20` · lifecycle pass · X-ad802c47cb

- Attacker: A PemilikUsaha or Staf user whose account is deactivated by a Super Admin while holding an active session and an open Livewire page
- Path: Admin\\Panel::toggleStatus \(app/Livewire/Admin/Panel.php:271\) or Admin\\Panel::konfirmasiBulkNonaktif \(app/Livewire/Admin/Panel.php:108\) sets is\_active=false without invalidating sessions -&gt; attacker sends POST /livewire/update with an existing page snapshot -&gt; HandleRequests::handleUpdate \(vendor/livewire/livewire/src/Mechanisms/HandleRequests/HandleRequests.php:154\) -&gt; PersistentMiddleware::filterMiddlewareByPersistentMiddleware \(vendor/livewire/livewire/src/Mechanisms/PersistentMiddleware/PersistentMiddleware.php:264-280\) only re-runs middleware in $persistentMiddleware \(PersistentMiddleware.php:18-27\), which includes Authenticate but omits App\\Http\\Middleware\\PastikanAktif because app/Providers/AppServiceProvider.php:20 never registers it -&gt; Livewire executes the component action for the deactivated user
- Missing control: PastikanAktif is not registered in Livewire's persistent middleware list, and Admin\\Panel deactivation handlers do not invalidate the target user's active sessions
- Impact: A deactivated user can continue performing state-changing business operations \(creating/issuing invoices, managing clients, updating settings\) on any already-open Livewire page after revocation until a full-page GET request occurs
- Fix: Register PastikanAktif::class \(and CekRole::class\) with Livewire::addPersistentMiddleware\(\) in AppServiceProvider::boot\(\) and delete the target user's rows from the sessions table upon deactivation in Admin\\Panel
- Second check: confirmed. Admin\\Panel deactivation handlers update is\_active to false without invalidating the target user's sessions, and AppServiceProvider does not register PastikanAktif in Livewire's PersistentMiddleware list, so POST /livewire/update does not re-run PastikanAktif. (`app/Providers/AppServiceProvider.php:20`) Gain: By sending POST /livewire/update from an already-open Livewire page, the deactivated user bypasses PastikanAktif and continues executing state-changing Livewire actions within their tenant until a full-page GET request or session expiration.. Blast radius: own.

### 15. CSV formula injection in business backup export

medium · confidence high · second check: confirmed · `app/Services/BackupDataUsaha.php:252` · unit review · F-9328dac6aa

- **Location check: soft.** identifier \`tambahCsvLaporan\` not near the cited line.
- Attacker: An unauthenticated client with a public quotation link who submits \`catatan\_klien\` via \`PublikPenawaranController::respon\`.
- Path: \`PublikPenawaranController::respon\` \(app/Http/Controllers/PublikPenawaranController.php:48-57\) stores \`catatan\_klien\` -&gt; \`BackupDataController::unduh\` \(app/Http/Controllers/BackupDataController.php:19\) calls \`BackupDataUsaha::buatArchive\` -&gt; \`BackupDataUsaha::tambahCsvLaporan\` \(app/Services/BackupDataUsaha.php:139\) passes \`$quo-&gt;catatan\_klien\` to \`BackupDataUsaha::buatCsv\` \(app/Services/BackupDataUsaha.php:245-253\) -&gt; \`fputcsv\($stream, $row, ';'\)\` writes unescaped values to an Excel-formatted CSV.
- Missing control: Formula-triggering prefixes \(\`=\`, \`+\`, \`-\`, \`@​\`, \`\\t\`, \`\\r\`\) are not neutralized before calling \`fputcsv\`.
- Impact: When the business owner downloads the backup archive and opens \`laporan/04-penawaran-harga.csv\` in Microsoft Excel, formula payloads in \`catatan\_klien\` can execute arbitrary formulas or commands on the owner's machine.
- Fix: Sanitize string cell values in \`BackupDataUsaha::buatCsv\` before \`fputcsv\` by prefixing any value starting with \`=\`, \`+\`, \`-\`, \`@​\`, \`\\t\`, or \`\\r\` with a single quote \(\`'\`\).
- Second check: confirmed. PublikPenawaranController::respon stores catatan\_klien directly and BackupDataUsaha::buatCsv writes it via fputcsv with a UTF-8 BOM and semicolon delimiter without neutralizing formula prefixes \(=, +, -, @​, \\t, \\r\). (`app/Services/BackupDataUsaha.php:252`) Gain: Can inject Excel formula payloads into laporan/04-penawaran-harga.csv in the business owner's backup ZIP, which may execute formulas or commands when opened in Microsoft Excel.. Blast radius: other-users.

### 16. Session cookie lacks Secure flag by default

medium (reported low) · conditional · confidence medium · second check: confirmed · `config/session.php:172` · unit review · F-faded36a4b

- **Holds if:** The deployed environment does not set SESSION\_SECURE\_COOKIE=true in .env and no upstream proxy or server enforces HSTS and rewrites Set-Cookie with Secure.
- Attacker: An on-path network attacker on a shared network with an authenticated user
- Path: config/session.php:172 defines 'secure' =&gt; env\('SESSION\_SECURE\_COOKIE'\) which defaults to null -&gt; .env.example omits SESSION\_SECURE\_COOKIE -&gt; Laravel's StartSession middleware treats null as false and issues the session cookie without the Secure attribute, while app/Http/Middleware/KeamananAplikasi.php:137-155 does not set Strict-Transport-Security
- Missing control: The session cookie 'secure' option is not defaulted to true for non-local/HTTPS environments
- Impact: A network attacker can trigger or intercept a plain HTTP request to the application domain and capture the victim's session cookie in cleartext.
- Fix: Default 'secure' to true when not in local development, e.g. env\('SESSION\_SECURE\_COOKIE', env\('APP\_ENV'\) === 'production'\), and document SESSION\_SECURE\_COOKIE in .env.example.
- Second check: confirmed. config/session.php sets 'secure' =&gt; env\('SESSION\_SECURE\_COOKIE'\) which defaults to null, .env.example omits SESSION\_SECURE\_COOKIE, and KeamananAplikasi does not set Strict-Transport-Security. (`config/session.php:172`) Gain: The attacker can capture a victim's session cookie in cleartext over a plain HTTP request and hijack their session.. Blast radius: other-tenants.

### 17. Unvalidated .gitmodules submodule paths passed to fs.existsSync and fs.readdirSync

low · confidence high · second check: confirmed · `.agents/skills/security-audit/advise.cjs:133` · unit review · F-e5ab72fef8

- Attacker: A party that controls the contents of the audited repository, specifically \`.gitmodules\`.
- Path: \`.gitmodules\` submodule path -&gt; \`.agents/skills/security-audit/advise.cjs:132\` \(\`git\(repo, \["config", "--file", ".gitmodules", "--get-regexp", "path"\]\)\`\) -&gt; \`.agents/skills/security-audit/advise.cjs:133\` \(\`fs.existsSync\(path.join\(repo, m\)\)\` and \`fs.readdirSync\(path.join\(repo, m\)\)\`\).
- Missing control: \`execution\(\)\` does not validate that each submodule path \`m\` stays within \`repo\` \(no \`..\` traversal or symlinks\) or verify that the path is a directory before calling \`fs.readdirSync\`.
- Impact: A crafted \`.gitmodules\` can probe whether arbitrary directories outside \`repo\` exist and are empty \(reported in \`emptySubmodules\`\), or raise an uncaught \`ENOTDIR\`/\`EACCES\` exception in \`fs.readdirSync\` that aborts \`advise\`.
- Fix: Validate that \`m\` is a relative path without \`..\` segments that resolves inside \`repo\`, avoid following symlinks, and check \`lstatSync\(...\).isDirectory\(\)\` with error handling before \`fs.readdirSync\`.
- Second check: confirmed. advise.cjs passes .gitmodules path values directly to path.join\(repo, m\) and fs.existsSync/fs.readdirSync without containment checks or directory/error handling; this is in the .agents/skills/security-audit tooling rather than the shipped Laravel app. (`.agents/skills/security-audit/advise.cjs:133`) Gain: Can probe existence and emptiness of directories outside the repository root via .. in .gitmodules paths or trigger an uncaught ENOTDIR/EACCES exception in fs.readdirSync.. Blast radius: own.

### 18. Unbounded read and missing parent-symlink check in headTexts worktree mode

low · confidence high · second check: confirmed · `.agents/skills/security-audit/diff-review/build-packet.cjs:524` · unit review · F-0cfdc28f5e

- Attacker: Author of an audited repository or working tree when build-packet.cjs is run with --head WORKTREE.
- Path: build\(\) with --head WORKTREE -&gt; headTexts\(git, top, review, null\) at .agents/skills/security-audit/diff-review/build-packet.cjs:804 -&gt; fs.lstatSync\(full\) and fs.readFileSync\(full, "utf8"\) at .agents/skills/security-audit/diff-review/build-packet.cjs:522-524 -&gt; text.slice\(0, LIMITS.selectionFileBytes\) at .agents/skills/security-audit/diff-review/build-packet.cjs:527.
- Missing control: headTexts does not use targetFiles.readTarget \(which enforces maxBytes, checks parent directories for symlinks, and opens with O\_NOFOLLOW/O\_NONBLOCK\); it reads the entire file into memory before slicing and does not check parent directories for symlinks.
- Impact: A large tracked file in the working tree can cause excessive memory consumption or OOM in build-packet.cjs, and a symlinked parent directory can cause a read outside the repository or blocking on a special file without --accept-symlinks.
- Fix: Use targetFiles.readTarget\(top, f.path, { maxBytes: LIMITS.selectionFileBytes }\) \(or openTarget/readOpen with a size cap and parent-symlink check\) instead of raw fs.lstatSync and fs.readFileSync in headTexts.
- Second check: confirmed. headTexts calls fs.lstatSync\(full\) and fs.readFileSync\(full, 'utf8'\) before slicing to LIMITS.selectionFileBytes and does not check parent directories for symlinks; this is in .agents/skills/security-audit tooling. (`.agents/skills/security-audit/diff-review/build-packet.cjs:524`) Gain: Can cause excessive memory allocation by placing a large tracked file in the working tree \(read whole before slicing\) or read through a symlinked parent directory.. Blast radius: own.

### 19. Unsanitized entry id interpolated into entry-group prompt outside data fence

low · confidence high · second check: confirmed · `.agents/skills/security-audit/unit-review/cross-unit.cjs:712` · unit review · F-c45cd20de5

- Attacker: Hostile target repository that prompt-injects the entry-inventory agent to emit a crafted id in entries\[\]
- Path: entryReplies\(\) \(.agents/skills/security-audit/unit-review/cross-unit.cjs:668\) -&gt; entryGroups\(\) \(.agents/skills/security-audit/unit-review/cross-unit.cjs:642-643, 646\) and formOutliers\(\) \(.agents/skills/security-audit/unit-review/cross-unit.cjs:615\) -&gt; writeEntry\(\) \(.agents/skills/security-audit/unit-review/cross-unit.cjs:712-713\) interpolates o.entry raw into the \#\# Outliers markdown section
- Missing control: gate.cleanText\(\) is applied to e.id inside itemBlocks at cross-unit.cjs:709 and to o.field/o.reads/o.other at cross-unit.cjs:606,615-616, but is omitted for o.entry before writing to g001.md outside the backtick fence
- Impact: An attacker who controls an entry id in the inventory reply can inject newlines, markdown headings, and the === END OF ENTRY DATA === delimiter into the entry-group prompt
- Fix: Sanitize e.id with gate.cleanText\(String\(e.id \|\| "?"\), 20\) when constructing outlier records in entryGroups\(\) and formOutliers\(\), or in line\(\) at cross-unit.cjs:712
- Second check: confirmed. writeEntry\(\) applies gate.cleanText\(\) to e.id inside itemBlocks but interpolates o.entry raw in the Outliers line formatter; this is in .agents/skills/security-audit tooling. (`.agents/skills/security-audit/unit-review/cross-unit.cjs:712`) Gain: Can inject unescaped newlines, markdown headings, or the === END OF ENTRY DATA === delimiter into the \#\# Outliers section of the entry-group prompt.. Blast radius: own.

### 20. Lockfile path in dependency gaps is rendered unescaped into FINAL-REPORT.md

low · confidence high · second check: confirmed · `.agents/skills/security-audit/unit-review/final-report.cjs:247` · unit review · F-70fcdda65e

- Attacker: A hostile target repository containing a lockfile under a directory name with markdown or control characters
- Path: deps.json lockfiles\[\].file -&gt; final-report.cjs:247 interpolates file directly into gaps\[\] -&gt; final-report.cjs:465 writes gaps\[\] raw into FINAL-REPORT.md
- Missing control: file is not passed through gate.cleanText\(\) or gate.md\(\) before being written to the Markdown report, unlike the error message on the same line and finding fields in render\(\)
- Impact: A crafted path in the audited repository can inject arbitrary Markdown formatting or invisible/control characters into FINAL-REPORT.md
- Fix: Format file with gate.md\(gate.cleanText\(file, 300\)\) \(or backtick-quote it with code\(\)\) at final-report.cjs:247
- Second check: confirmed. final-report.cjs interpolates lockfile file directly into gaps\[\] without gate.cleanText\(\) or gate.md\(\) and writes gaps\[\] raw to FINAL-REPORT.md; this is in .agents/skills/security-audit tooling. (`.agents/skills/security-audit/unit-review/final-report.cjs:247`) Gain: Can inject unescaped markdown formatting or control characters into the Gaps section of FINAL-REPORT.md.. Blast radius: own.

### 21. Per-finding normalisation in readUnit bypasses the findingsRead count limit

low · confidence high · second check: confirmed · `.agents/skills/security-audit/unit-review/merge-units.cjs:158` · unit review · F-e2c3dd3526

- Attacker: A prompt-injected or malformed reviewer output file \(&lt;unit&gt;.json/.txt/.md\) up to 8 MB containing thousands of finding objects
- Path: readUnit\(\) at merge-units.cjs:148 checks the 8 MB file size limit -&gt; merge-units.cjs:156 iterates over review.findings -&gt; merge-units.cjs:158 passes a 1-element array { findings: \[finding\] } to gate.normaliseReview\(\) -&gt; merge-units.cjs:337-345 runs O\(n^2\) dedupe/sameDefect and writes all findings to findings.json and baseline.json
- Missing control: readUnit\(\) wraps each finding individually, bypassing gate.normaliseReview\(\)'s LIMITS.findingsRead \(300\) check without enforcing any per-unit or total finding count limit
- Impact: An oversized reviewer output with thousands of valid finding objects can cause excessive CPU time in O\(n^2\) deduplication and bloat findings.json and baseline.json
- Fix: Check review.findings.length against a cap \(such as gate.LIMITS.findingsRead\) in readUnit\(\) before iterating over review.findings
- Second check: confirmed. readUnit\(\) calls gate.normaliseReview\({ findings: \[finding\] }\) per finding in a loop, bypassing LIMITS.findingsRead \(300\); this is in .agents/skills/security-audit tooling. (`.agents/skills/security-audit/unit-review/merge-units.cjs:158`) Gain: Bypasses the 300-finding cap in gate.normaliseReview\(\), allowing thousands of findings to enter O\(n^2\) deduplication and bloat findings.json/baseline.json.. Blast radius: own.

### 22. Deactivated account enumeration via login error message before password check

low · confidence high · second check: confirmed · `app/Livewire/Auth/Login.php:51` · unit review · F-9f8658ff8b

- Attacker: Unauthenticated user submitting email addresses on the login form.
- Path: Login::masuk\(\) \(app/Livewire/Auth/Login.php:49-57\) queries User::where\('email', $this-&gt;email\)-&gt;first\(\) and returns 'Akun Anda sedang dinonaktifkan.' when \!$user-&gt;is\_active before Auth::attempt\(\) checks the password.
- Missing control: Checking account active status only after password verification succeeds, or returning the generic authentication failure message when the password is not verified.
- Impact: An unauthenticated attacker can probe email addresses to determine whether they belong to deactivated accounts.
- Fix: Verify credentials with Auth::attempt\(\) first, and only check \!$user-&gt;is\_active \(and log out if inactive\) after a valid password is provided.
- Second check: confirmed. Login::masuk\(\) checks \!$user-&gt;is\_active and throws 'Akun Anda sedang dinonaktifkan...' before Auth::attempt\(\) verifies the password. (`app/Livewire/Auth/Login.php:51`) Gain: Can determine whether an email address belongs to a deactivated account without knowing the password.. Blast radius: other-users.

### 23. Password reset email trigger lacks per-recipient rate limit

low · confidence high · second check: confirmed · `app/Livewire/Auth/LupaPassword.php:33` · unit review · F-4360f21e7d

- Attacker: Unauthenticated user submitting target email addresses to LupaPassword::kirimTautan\(\).
- Path: LupaPassword::kirimTautan\(\) \(app/Livewire/Auth/LupaPassword.php:33-69\) rate-limits only on 'lupa-password:'.request\(\)-&gt;ip\(\), invalidates previous OTPs, and calls $user-&gt;notify\(new ResetPasswordOtpNotification\(...\)\).
- Missing control: A cumulative rate limit keyed on the canonicalized recipient email address \(e.g., Str::lower\(trim\($this-&gt;email\)\)\) in addition to the IP-based limit.
- Impact: An attacker rotating IPs \(or sending up to 5 requests/minute from one IP\) can repeatedly invalidate a victim's active reset OTPs and flood their inbox.
- Fix: Add a per-email RateLimiter check keyed on Str::lower\(trim\($this-&gt;email\)\) before creating OTP records and dispatching ResetPasswordOtpNotification.
- Second check: confirmed. LupaPassword::kirimTautan\(\) only rate-limits by 'lupa-password:'.request\(\)-&gt;ip\(\) with no per-recipient email rate limit before invalidating OTPs and sending the reset notification. (`app/Livewire/Auth/LupaPassword.php:33`) Gain: By rotating IPs, can bypass the IP-only rate limit to repeatedly invalidate a victim's active reset OTPs and flood their inbox.. Blast radius: other-users.

### 24. Missing upper bounds on recurring invoice items allow integer overflow

low · confidence high · second check: confirmed · `app/Livewire/Invoice/Berulang.php:118` · cross-unit pass · X-920fd39182

- Attacker: An authenticated tenant user \(PemilikUsaha or Staf\) controlling recurring invoice item quantities and unit prices
- Path: app/Livewire/Invoice/Berulang.php:118-122 stores unbounded items.\*.jumlah and items.\*.harga\_satuan -&gt; app/Livewire/Invoice/Berulang.php:167 \(or app/Console/Commands/ProsesInvoiceBerulang.php:40\) passes them to app/Services/HitungInvoice.php:39,48 -&gt; \(int\) round\($jumlah \* $hargaSatuan\) overflows 64-bit signed integer and fails unsignedBigInteger persistence
- Missing control: Validation rules in Berulang::simpan\(\) lack max array count and upper bounds on items.\*.jumlah and items.\*.harga\_satuan.
- Impact: The tenant's recurring invoice calculation overflows or throws a database out-of-range exception, and when processed by ProsesInvoiceBerulang \(F-631c0a86c7\) aborts recurring invoice generation.
- Fix: Add max bounds to items \(e.g. max:100\), items.\*.jumlah \(e.g. max:1000000\), and items.\*.harga\_satuan \(e.g. max:100000000000\) in Berulang::simpan\(\).
- Second check: confirmed. Berulang::simpan\(\) validates items.\*.jumlah as numeric gt:0 and items.\*.harga\_satuan as integer min:0 with no upper bounds, allowing HitungInvoice::hitung\(\) to overflow \(int\) round\($jumlah \* $hargaSatuan\) and crash ProsesInvoiceBerulang::handle\(\) which lacks per-schedule exception handling. (`app/Livewire/Invoice/Berulang.php:118-122, app/Services/HitungInvoice.php:39,48, app/Console/Commands/ProsesInvoiceBerulang.php:29-47`) Gain: By supplying unbounded items.\*.jumlah or items.\*.harga\_satuan values, the user can trigger a 64-bit integer overflow in HitungInvoice::hitung\(\) and a database out-of-range exception during Invoice::create\(\), which aborts the unguarded foreach loop in ProsesInvoiceBerulang::handle\(\) and blocks subsequent tenants' recurring invoices.. Blast radius: other-tenants.

### 25. Non-atomic payment recording in konfirmasiLunas allows invoice overpayment

low · confidence high · second check: confirmed · `app/Livewire/Invoice/Daftar.php:127` · unit review · F-e56088544f

- Attacker: Authenticated Pemilik Usaha or Staf sending concurrent konfirmasiLunas\(\) Livewire requests for the same unpaid invoice.
- Path: Daftar::konfirmasiLunas\(\) \(app/Livewire/Invoice/Daftar.php:129-164\) reads $sisa = $invoice-&gt;sisaTagihan\(\), validates jumlahBayar &lt;= $sisa, then inserts PembayaranInvoice and updates total\_dibayar without a database transaction or row lock.
- Missing control: DB::transaction\(\) with Invoice::lockForUpdate\(\) re-checking sisaTagihan\(\) before inserting the payment and updating total\_dibayar.
- Impact: Concurrent payment submissions can both pass validation and record total\_dibayar exceeding the invoice total.
- Fix: Wrap the balance check, payment creation, and invoice update in DB::transaction\(\) using Invoice::lockForUpdate\(\).
- Second check: confirmed. Daftar::konfirmasiLunas\(\) validates jumlahBayar against sisaTagihan\(\) and updates total\_dibayar without a database transaction or lockForUpdate\(\) on the invoice row. (`app/Livewire/Invoice/Daftar.php:129`) Gain: By sending concurrent konfirmasiLunas\(\) requests, can record payments exceeding the invoice total \(overpayment\).. Blast radius: own.

### 26. Unbounded and unvalidated base64 signature upload in Invoice Form

low · confidence high · second check: confirmed · `app/Livewire/Invoice/Form.php:400` · unit review · F-6af8d0dab8

- Attacker: Authenticated Pemilik Usaha or Staf controlling modeTtd='gambar' and ttdDataUrl in Livewire requests.
- Path: ttdDataUrl \(app/Livewire/Invoice/Form.php:63\) -&gt; prosesTandaTangan\(\) \(app/Livewire/Invoice/Form.php:400-407\) only checks str\_starts\_with\('data:image/png;base64,'\) and base64\_decode\(..., true\) -&gt; Storage::disk\('public'\)-&gt;put\('ttd-invoice/'.Str::uuid\(\).'.png', $binary\).
- Missing control: Size limit \(matching the 2 MB limit on ttdUpload\) and image content validation \(e.g., getimagesizefromstring\(\) verifying IMAGETYPE\_PNG\) before writing to public storage.
- Impact: An authenticated user can decode arbitrarily large base64 payloads in memory and store non-image binary files with a .png extension on the public disk.
- Fix: Enforce a maximum decoded byte size of 2 MB and verify getimagesizefromstring\($binary\) returns IMAGETYPE\_PNG before calling Storage::disk\('public'\)-&gt;put\(\).
- Second check: confirmed. Form::prosesTandaTangan\(\) only checks the data:image/png;base64, prefix and base64\_decode\(..., true\) on ttdDataUrl without size or image-type validation before writing to public storage. (`app/Livewire/Invoice/Form.php:400`) Gain: Can bypass the 2 MB size limit and image content validation by submitting an arbitrarily large or non-PNG base64 payload in ttdDataUrl, written with a .png extension to the public disk.. Blast radius: own.

### 27. Unbounded and unvalidated base64 signature upload in Onboarding

low · confidence high · second check: confirmed · `app/Livewire/Onboarding/Index.php:80` · unit review · F-b2a6ecdcbb

- Attacker: Authenticated user completing onboarding without an Usaha, controlling modeTtd='gambar' and ttdDataUrl.
- Path: ttdDataUrl \(app/Livewire/Onboarding/Index.php:38\) -&gt; simpan\(\) \(app/Livewire/Onboarding/Index.php:80-86\) only checks str\_starts\_with\('data:image/png;base64,'\) and base64\_decode\(..., true\) -&gt; Storage::disk\('public'\)-&gt;put\('ttd-usaha/'.Str::uuid\(\).'.png', $binary\).
- Missing control: Size limit \(matching the 2 MB limit on ttdUpload\) and image content validation \(e.g., getimagesizefromstring\(\) verifying IMAGETYPE\_PNG\) before writing to public storage.
- Impact: An authenticated user can decode arbitrarily large base64 payloads in memory and store non-image binary files with a .png extension on the public disk.
- Fix: Enforce a maximum decoded byte size of 2 MB and verify getimagesizefromstring\($binary\) returns IMAGETYPE\_PNG before calling Storage::disk\('public'\)-&gt;put\(\).
- Second check: confirmed. Onboarding\\Index::simpan\(\) validates ttdUpload \(image, mimes:png,jpg,jpeg, max:2048\) but omits ttdDataUrl and modeTtd from validate\(\), only checking the data:image/png;base64, prefix and base64\_decode\(\) before writing to public storage. (`app/Livewire/Onboarding/Index.php:55-86`) Gain: The user can bypass the 2 MB size limit and image content validation to decode arbitrarily large base64 payloads in memory and write non-PNG binary files with a .png extension to public storage.. Blast radius: own.

### 28. Unvalidated qrisUpload stored to public disk in hapusLogo

low (reported medium) · confidence high · second check: confirmed · `app/Livewire/Pengaturan/Usaha.php:141` · unit review · F-dc1e6d7963

- Attacker: An authenticated PemilikUsaha who uploads a file to Livewire's temporary upload endpoint for qrisUpload and invokes hapusLogo.
- Path: app/Livewire/Pengaturan/Usaha.php:129 hapusLogo\(\) -&gt; :137 if \($this-&gt;qrisUpload\) -&gt; :141 $this-&gt;qrisUpload-&gt;store\('qris-usaha', 'public'\) without calling $this-&gt;validate\(\).
- Missing control: Validation of qrisUpload \(image, mimes:png,jpg,jpeg, max:2048\) before storing to the public disk, as done in simpan\(\) at :273.
- Impact: An attacker can write arbitrary file types \(such as .html or .svg, up to Livewire's 12 MB default temporary upload limit\) to the public storage disk.
- Fix: Remove the stray qrisUpload storage logic from hapusLogo\(\), or validate qrisUpload with \['image', 'mimes:png,jpg,jpeg', 'max:2048'\] before storing.
- Second check: confirmed. hapusLogo\(\) calls $this-&gt;qrisUpload-&gt;store\('qris-usaha', 'public'\) without calling $this-&gt;validate\(\), bypassing the image/mimes/max rules enforced in simpan\(\), though the resulting random path is discarded. (`app/Livewire/Pengaturan/Usaha.php:137-142`) Gain: Can write unvalidated file types \(up to Livewire's 12 MB temporary upload limit\) to storage/app/public/qris-usaha/, though the generated random filename is neither saved to the database nor returned to the client.. Blast radius: own.

### 29. Unbounded and unvalidated base64 signature upload in ttdDataUrl

low · confidence high · second check: confirmed · `app/Livewire/Pengaturan/Usaha.php:309` · unit review · F-1b7641e4f6

- Attacker: An authenticated PemilikUsaha who sets modeTtd to 'gambar' and supplies an arbitrary ttdDataUrl string to simpan\(\).
- Path: app/Livewire/Pengaturan/Usaha.php:262 simpan\(\) -&gt; :267-282 $this-&gt;validate\(...\) \(omits ttdDataUrl and modeTtd\) -&gt; :308 checks prefix 'data:image/png;base64,' -&gt; :309 base64\_decode\(...\) -&gt; :312 Storage::disk\('public'\)-&gt;put\($ttdPath, $binary\).
- Missing control: Decoded byte size limit \(2 MB\) and PNG image content verification on ttdDataUrl.
- Impact: A user can write arbitrarily large or non-image binary files with a .png extension to public storage.
- Fix: Enforce a 2 MB maximum decoded size and verify getimagesizefromstring\($binary\) returns IMAGETYPE\_PNG before storing.
- Second check: confirmed. Pengaturan\\Usaha::simpan\(\) validates ttdUpload \(image, mimes:png,jpg,jpeg, max:2048\) but omits ttdDataUrl and modeTtd from validate\(\), only checking the data:image/png;base64, prefix and base64\_decode\(\) before writing to public storage. (`app/Livewire/Pengaturan/Usaha.php:267-314`) Gain: The user can bypass the 2 MB size limit and image content validation to decode arbitrarily large base64 payloads in memory and write non-PNG binary files with a .png extension to public storage.. Blast radius: own.

### 30. PengaturanWebsite::ambil\(\) fails open to registrasi\_terbuka=true on cache or lookup error

low · confidence high · second check: confirmed · `app/Models/PengaturanWebsite.php:42` · unit review · F-54fdf0baa0

- Attacker: An unauthenticated user submitting the public registration form
- Path: Daftar::daftar\(\) \(app/Livewire/Auth/Daftar.php:53\) -&gt; PengaturanWebsite::ambil\(\) \(app/Models/PengaturanWebsite.php:35-48\) -&gt; catch \(Throwable\) at line 42 returns a fallback model with 'registrasi\_terbuka' =&gt; true at line 46
- Missing control: When Cache::remember\(\) throws an exception \(e.g., cache backend failure while the database is still available\), PengaturanWebsite::ambil\(\) does not fall back to a direct database query or fail closed with 'registrasi\_terbuka' =&gt; false.
- Impact: If an administrator has disabled public registration \(registrasi\_terbuka = false\) and the cache store raises an exception, unauthenticated users can bypass the registration lock and create new accounts.
- Fix: On cache failure, attempt a direct database lookup first or default 'registrasi\_terbuka' =&gt; false in the catch \(Throwable\) fallback at app/Models/PengaturanWebsite.php:46.
- Second check: confirmed. PengaturanWebsite::ambil\(\) catches any Throwable from Cache::remember\(\) and returns a fallback model with registrasi\_terbuka =&gt; true instead of querying the database directly or failing closed. (`app/Models/PengaturanWebsite.php:33-49`) Gain: Unauthenticated users can bypass a disabled registration setting and create new PemilikUsaha accounts if Cache::remember\(\) throws an exception.. Blast radius: own.

## Facts for the owners

Each item is a candidate that one fact outside what the agents could read decides: in a deployed setting, another service, or another repository. Check the fact; when it holds, the candidate is a defect.

- The deployed environment does not set SESSION\_SECURE\_COOKIE=true in .env and no upstream proxy or server enforces HSTS and rewrites Set-Cookie with Secure. Decides the conditional finding F-faded36a4b.

## Refuted and not security

The second check refuted each of these, or found no security effect. The checker is a model too: read the reason before you close one.

- F-821cb354bf: Missing row lock allows duplicate invoice creation when converting a quotation. not-security: KonversiPenawaranKeInvoice::konversi\(\) lacks lockForUpdate\(\) so concurrent requests can create a duplicate unlinked draft invoice in the caller's own Usaha, which has no security effect because the caller can already create unlimited draft invoices. (`app/Services/KonversiPenawaranKeInvoice.php:14-64`)

## Sources

- report\findings.json
- report\cross-unit.json
- report\lifecycle\cross-unit.json
- report\variants\cross-unit.json

<sub>Automated review. It does not replace human review.</sub>
