# Installing the Pharma Sales CRM on Hostinger

© Solvix Web · Damini Rana · +91 82190 60177

Each pharma company gets its **own** installation, on its own hosting, with its own database.

## 1. What the hosting needs

- A plan with **SSH** or at least **File Manager + Cron Jobs** (Hostinger Premium or Business).
- PHP **8.3** (hPanel → Advanced → PHP Configuration). Extensions: pdo_mysql, mbstring, openssl,
  gd, zip, xml, intl, fileinfo, curl (all on by default at Hostinger).
- One MySQL database (hPanel → Databases → Management).
- **HTTPS** on the sub-domain (hPanel → Security → SSL; the free SSL is fine).

## 2. Sub-domain and upload

1. hPanel → **Domains → Subdomains**: create one with a name that is hard to guess, e.g.
   `team-x7k.company.com` rather than `crm.company.com`. Keep the folder Hostinger suggests.
2. hPanel → **Security → SSL**: make sure the sub-domain has the free SSL (HTTPS). Wait until it shows *Active*.
3. hPanel → **Databases → Management**: create a database and a user with a strong password. Note the
   three values (database name, user, password); Hostinger adds a prefix like `u123456789_`.
4. **File Manager** → open the sub-domain's folder → delete the default `default.php` / `index.html`
   → upload `pharma-sales-crm-<version>.zip` → right-click → **Extract** into the same folder.
   (The zip already contains `vendor/`; Composer is not needed.)
5. The `.htaccess` in that folder sends every request into `public/`, so `.env`, `storage` and
   `vendor` can never be opened from a browser. (If your plan lets you set the sub-domain's document
   root to the `public` folder, that is even better.)

### "Not public": what is and is not possible

A sub-domain is on the internet, and it has to be: WhatsApp, IndiaMART, Facebook and the website
form must reach it, and salespeople in the field open it on mobile data. What the CRM does instead:

- Every page needs a login; no client data is shown to anyone without one (Rule 1).
- Search engines are told not to list it (`robots.txt` and a `noindex` header on every reply).
- Setup is locked with a code only you know (`CRM_SETUP_CODE`, step 3), so nobody who finds the
  address before you can make themselves admin.
- Wrong passwords lock that email for a while; 2-step login for admins and managers; secrets encrypted.
- Optional: `CRM_ALLOWED_IPS` lets only the office IP open the CRM. Use it only if everyone works
  from the office: it also blocks salespeople on mobile data. Webhooks keep working.

## 3. Settings file

### Easiest: the web installer (no SSH)

After extracting the zip, open `https://team-x7k.company.com` in the browser. With no settings
file yet, the CRM opens its **installer**:

1. It checks the hosting (PHP version, extensions, writable folders). Fix any red ✗ with hosting support.
2. Enter the CRM's address and the database name, user and password from step 2.3, then **Install**.
   It writes `.env` (with a new `APP_KEY`, `APP_DEBUG=false` and a one-time setup code), creates the
   tables and shows the setup code with a button to create the company and admin (step 5).
3. It refuses to run again once the CRM is installed, and refuses a database that already has a CRM in it.

Then add the cron line (step 4) and, for a company on a Solvix plan, the licence key (section 19).
**Download a copy of `.env`** (File Manager) and keep it safe — see the note below.

### By hand (SSH)

1. File Manager → copy `.env.example` to `.env` → **Edit** `.env`:
   - `APP_URL=https://team-x7k.company.com`
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from step 2.3 (`DB_HOST=localhost` on Hostinger)
   - `CRM_SETUP_CODE=` any secret word of 8+ characters (asked once on the setup page)
2. Over SSH (hPanel → Advanced → SSH Access), in the sub-domain's folder, run:
   ```sh
   php artisan key:generate --force
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   chmod 600 .env
   ```
   Without SSH: hPanel → Advanced → Cron Jobs can run each command once as a one-time job
   (`cd /full/path/to/folder && php artisan key:generate --force`, and so on).
   After any later change to `.env`, run `php artisan config:cache` again.

**Keep a copy of `.env` somewhere safe.** `APP_KEY` inside it decrypts phone numbers, emails,
messages and the WhatsApp keys. Without it, even a backup cannot be read.

## 4. Cron (one line, every minute)

hPanel → Advanced → Cron Jobs → type **Custom** → Minute, Hour, Day, Month, Weekday all
"Every… (*)" → command (full paths; `USER` and the folder as File Manager shows them):
```
/opt/alt/php83/usr/bin/php /home/USER/domains/company.com/public_html/crm/artisan schedule:run >> /home/USER/domains/company.com/public_html/crm/storage/logs/cron.log 2>&1
```
This one line runs: WhatsApp campaigns in the background, fetching leads (IndiaMART, email…), follow-up
reminders every minute, auto follow-ups (WhatsApp, email, SMS), the nightly lead score, the daily licence check,
the nightly attendance close and the morning automations (follow-up tasks, overdue alerts).
Everything runs inside that one PHP process, so it works on hosting where `proc_open` is
turned off (Hostinger). **System check** shows "Cron runs every minute" and "Background tasks run"
in green within two minutes; errors are in `storage/logs/`.

## 5. First login

Open `https://team-x7k.company.com`. The setup page asks for the setup code from `.env`, the
company name, GSTIN, office timing and the first admin. Then, as admin:

1. **System check** (sidebar → Admin) must show no red rows.
   Also open `https://team-x7k.company.com/.env` in a browser: it must show an error page, not the file.
2. **My profile → 2-step login**: turn it on for every admin and manager.
3. **Users**: add the team (role, manager, language, personal timing).
4. **Masters, Products, Office hours, Roles & permissions, Automations**: set to your needs.

## 6. WhatsApp (Meta Cloud API)

In Meta Business Manager (business.facebook.com):

1. Verify the business. Create an app of type **Business** and add the **WhatsApp** product.
2. Add each salesperson's number to the WhatsApp Business Account (use Meta's *coexistence*
   option if they want to keep using the WhatsApp Business app on their phone).
3. Create a **System user** with a **permanent access token** (permissions:
   `whatsapp_business_messaging`, `whatsapp_business_management`).
4. App settings → Basic → copy the **App secret**.

In the CRM → **WhatsApp settings**:

1. Paste the access token and app secret, save. They are stored encrypted.
2. Copy the **Callback URL** and **Verify token** shown there into Meta → WhatsApp →
   Configuration → Webhook, and subscribe to **messages**.
3. Add every number with its **Phone number ID** (Meta → WhatsApp → API setup) and choose which
   salesperson it belongs to. A number with no salesperson is a shared company number.
4. Send a test message to a number from your own phone: it must appear in **WhatsApp inbox**.

For **Marketing**, first create message templates in Meta WhatsApp Manager and wait for approval.
In the CRM use the exact template name and language code.

Charges for WhatsApp messages are billed by Meta to the payment method on the WhatsApp Business
Account (it can be your card). Replies within 24 hours of a client's message are free under Meta's
current pricing; templates are charged per message. Check Meta's current price list.

## 7. Lead integrations (IndiaMART, TradeIndia, JustDial, Facebook, Google Ads, website…)

Admin → **Lead integrations**. Each platform has a card: switch it on, paste the key, save.
Every lead is tagged with its platform (IndiaMART, Google Ads, Instagram Ads, Website,
Google (search), Reference…). The same enquiry never becomes two leads; a client already in
the CRM gets an "enquiry again" note and their salesperson is told. "Who gets these leads"
can send one platform's leads to chosen people; otherwise the Automations setting decides.

| Platform | What to do |
|---|---|
| IndiaMART | Seller panel → Lead Manager → CRM integration → generate the **CRM key**, paste it. Leads are fetched every 10 minutes (IndiaMART allows one fetch in 5 minutes). For instant leads also give IndiaMART the receiving link (Push API). |
| TradeIndia | My TradeIndia → Inquiries → CRM API: **User ID, Profile ID, key**. Fetched every 10 minutes. |
| ExportersIndia | Ask their support for the lead API link; paste it with `{from}` and `{to}` where the dates go. Or give them the receiving link. |
| JustDial | Send the receiving link to the JustDial account manager (they push leads to it). |
| Facebook / Instagram lead ads | Meta app → Webhooks → *Page* → field `leadgen`, with the callback URL and verify token shown. Enter Page ID, a Page access token (System user, `leads_retrieval`, `pages_manage_metadata`, `pages_show_list`) and the app secret, save, press **Connect Page**. Instagram leads are tagged Instagram Ads. |
| Google Ads lead forms | Lead form asset → Lead delivery → Webhook: paste URL and key, press *Send test data* (a test proves the link and makes no lead). |
| Any other portal | If a portal gives an API link returning JSON, paste it (with `{from}`/`{to}`) and the name to show as source. |
| Email inbox | For portals and clients that send enquiries by email (Sulekha, pharma franchise portals, Alibaba, IndiaMART mails…). hPanel → **Emails** → create a mailbox such as `leads@company.com`; forward enquiry mails to it (portal settings, or a Gmail filter "forward to"). In the card enter server `imap.hostinger.com`, port 993, the address and its password (Gmail: an app password). Read every 10 minutes; nothing in the mailbox is changed. Add your own portals as rules: `pharmafranchisemart = PharmaFranchiseMart`. |
| Website forms (Elementor, Contact Form 7, WPForms) | Use the website form code, or the form's "Webhook" action with the Other apps receiving link. Field names such as "Mobile Number" or `your-email` are understood. |
| Other apps | Zapier, Pabbly, LinkedIn lead forms (via Zapier), IVR / missed-call systems: POST `name`, `phone`, `email`, `firm`, `city`, `message`, optional `source` and `tags` to the receiving link. |

The **receiving links are secret** (like a password): "Create a new link" stops the old one.
If a platform sends fields with other names, the card shows "Fields received last time"
(names only, never values) so the mapping can be checked. Errors show on the card and in System check.

Reference, walk-in, exhibition, cold call and Google Maps leads are added by the team: pick the
source and, for a reference, fill "Referred by". Any lead can have tags (comma separated) and the
lead list filters by source and by tag.

### New leads: the admin and managers give them out

Every new enquiry, from any platform (website, IndiaMART, TradeIndia, Facebook, Google, pharma portals,
WhatsApp company number, email…), first waits on **New leads** (sidebar; the number shows how many are
waiting). Only the admin and managers see it. Each row shows the date and exact time it came in, the
platform (and ad campaign), the client's name, firm, city, phone (call / WhatsApp), email and requirement.
Choose a person and **Give** — or tick many and give them together. That person gets an alert and the lead
appears in their Leads. Managers can give leads only to their own team. To give leads out automatically
instead, switch on *Give new leads out automatically* under Automations, or choose people per platform
under Integrations.

### Website enquiry form

The Lead integrations page shows a private link like `https://crm.company.com/webhook/lead/XXXX`
and the full form code to paste on the website. Fields: `name`, `phone`, `email`, `firm`, `city`,
`message`; optional `redirect` = thank-you page. The hidden empty `website` field catches bots.
The small script in the code fills `utm_source`, `utm_medium`, `utm_campaign`, `gclid`, `fbclid`
and `referrer`, so a lead is tagged **Google Ads**, **Facebook Ads**, **Instagram Ads**,
**Google (search)** or **Website** correctly.

## 8. Company links, catalogue and reviews

- **Share & reviews** (admin): enter website, phone, email, social pages and the **Google review link**
  (Google Business Profile → "Ask for reviews"). The team then sends the company profile or a review
  request from any lead in one click. For one message to all customers, get a WhatsApp template such as
  `review_request` approved in Meta and use the "Review request to all won customers" button.
- **Catalogue & files**: upload price lists and catalogues (up to 25 MB). Files stay outside the website
  folder; share links end after the chosen days and can be stopped.

## 9. Passwords: forgot, reset, login ID

- **Forgot password** on the login page sends a one-time link (60 minutes) to the person's email.
  For that, Company settings → **Email for "Forgot password"**: e.g. create `noreply@company.com`
  in hPanel → Emails, server `smtp.hostinger.com`, port 465, its password → **Send a test email to me**.
  Until email is set, a forgotten password appears to the admins as an alert.
- **Admin → Users → person**: type a new password (with "choose their own password at next
  login"), or **Email a reset link**. The login ID is the email, changed in the same form.
  Resetting logs the person out on every device.
- **The only admin is locked out** and email is not set: over SSH run
  `/opt/alt/php83/usr/bin/php artisan crm:reset-password admin@company.com` in the CRM folder.
  It prints a temporary password; a new one must be chosen right after logging in.

## 10. Chat translation (every Indian language)

The client writes in their language (Tamil, Malayalam, Bengali, Marathi, Hinglish…); the salesperson
sees the meaning in English, Hindi or Hinglish under each message. The salesperson replies in
English, Hindi or Hinglish, presses **Translate**, checks the translated text and the **Meaning check**
(the translation turned back into their language), corrects it if needed, and sends.

1. Get a free key from **Bhashini** (Government of India, 22 Indian languages, runs in India):
   open bhashini.gov.in → Sign up / Log in → **My Profile** → note the **User ID** and generate the
   **ULCA API key**.
2. CRM → **WhatsApp settings** → card **Translation**: service *Bhashini*, paste User ID and API key,
   tick "Translate client messages automatically", **Save**, then **Test** (e.g. Tamil).
3. Each person picks the language they read client messages in under **Profile**.
4. In a chat, the **Client's language** box fixes the language when it was guessed wrong.

Instead of Bhashini, the company can use its own Google Cloud Translation or Microsoft Translator
key (billed by Google/Microsoft to the company). Phone numbers, emails and links are never sent to
the translation service; every translation is kept encrypted so the same line is not sent twice.
A changed number (quantity, rate, date) is flagged before sending.

## 11. Chatbot, team inbox and broadcasts

**Chatbot** (Admin → Chatbot): switch it on, choose *Always* or *Only when the salesperson is away*,
and add your own questions & answers (franchise/PCD, delivery time, payment terms, address…).
It replies at once in the client's language with buttons *Price list · Place an order · Talk to a
person*. It answers only from your answers, product list (rate, composition, packing) and the PDF
price list; orders, samples, documents and payment questions become a task for the salesperson;
"talk to a person" or a complaint hands the chat over at once. When a salesperson replies, the bot
stays quiet in that chat (12 hours by default). Use **Try it** on the same page: nothing is sent.

**Team inbox**: chats on the company number go to the client's salesperson; managers can give a
chat to someone else, everyone can add team notes (never sent to the client) and close chats.
Filters: Mine, Unassigned, Waiting for call, Urgent, Chatbot answered, Closed.

**Broadcasts** (Marketing): approved template to thousands of clients by status, tag, city,
language, salesperson or "no order in N days"; with a photo or PDF on top (from Catalogue & files);
now or at a set time; pause, resume, cancel, send again to failed. Set your WhatsApp daily limit
under WhatsApp settings (250 / 1,000 / 10,000 / 100,000): the CRM stays within it and carries on
by itself the next day. The report shows delivered, read, replied, and orders and order value
from those clients since the broadcast. New number lists: Leads → Import with a tag, then pick the tag.

## 12. HR: employees, leave, TA/DA and payroll

1. **Holidays & HR rules** (Admin): add this year's festival holidays (national ones are added
   already), check DA (HQ / ex-HQ / outstation) and per-km rates, PF/ESI/professional tax.
   Weekly off stays under Office hours. Leave types: CL 12, SL 7, EL 15, LWP; change as you like.
2. **Employees**: for each person fill employee code, designation, HQ, joining date, salary
   (basic, HRA, allowances, PF/ESI ticks, PT, TDS), bank and IDs. Bank, ID, salary and personal
   details are stored encrypted; only the last 4 digits of Aadhaar are kept. Upload offer letters etc.
3. Everyone uses **Leave, claims & payslips**: ask for leave (weekly offs and holidays are not
   counted), claim DA/travel/hotel with a receipt photo, see payslips. Managers approve under
   **Approvals**; approved leave shows in attendance and is never marked absent.
4. **Payroll** (Admin): choose the month → draft. Absent days (½ for half day or a single punch)
   and leave without pay are cut for people who punch in; people who never punch get the full
   month. PF 12% of basic up to ₹15,000; ESI 0.75% if gross ≤ ₹21,000; PT and TDS as set; approved
   claims are added. Add incentive / other deduction, **Finalise**, then download the salary register
   and the bank transfer sheet. Everyone then sees their payslip PDF.

## 13. Team tracking, auto follow-ups and reports

- **Team tracking** (managers): each person's day — punch in/out with place, calls, client visits
  checked in with **Check in here** on the lead page, WhatsApp sent, new leads, quotations and orders,
  with a Google Maps route. The first good check-in saves the client's place; later check-ins more than
  300 m away are flagged. Places come only from punches and check-ins (never background tracking).
  To make location compulsory for punching: Holidays & HR rules → Attendance. The phone's browser must
  allow location for the CRM's address (it asks the first time).
- **Auto follow-ups** (Marketing → Auto follow-ups): rules such as "quotation sent, no reply in 2 days",
  "follow-up date reached", "no contact for 7 days", "no reorder in 30 days", "new lead not contacted in
  2 hours". Each needs an approved WhatsApp template (and optionally a message used when the client wrote
  in the last 24 hours). They go out every 15 minutes in office hours on working days, once per client per
  rule within its repeat days, never after STOP, within the daily limit.
- **Deals report**: pipeline by stage (and weighted), won/lost, win rate, average deal, days to win,
  by salesperson and source, lost reasons, deals not touched for 30 days, Excel.
- **Monthly sales report**: every salesperson's target, achieved %, orders, new vs repeat customers,
  growth over last month, leads, calls/visits and days present; Excel and PDF.

## 15. Calls: recording, calling list, lead score and reminders

- **Calling & SMS** (Admin): connect the company's own cloud telephony account.
  - **Exotel**: Account SID, API key, API token, region and Exophone. Then **Call (recorded)** on a
    lead, and **Call now** in the calling list, ring the salesperson's mobile (their number under Users)
    and then the client; the client sees the Exophone. When the call ends Exotel sends the result and the
    recording, which is copied to this server and plays on the lead's history.
  - **Other providers** (MyOperator, Knowlarity, Tata Smartflo, Servetel, Ozonetel…): choose *Other* and
    paste the receiving link into the provider's call webhook / call-end URL. Calls are matched to the
    client by number; a new number calling the company becomes a lead with source *Phone call*.
  - Without telephony: salespeople call from their own phone (**Call from my phone**) and can attach the
    phone's own call recording (mp3, m4a, aac, wav, ogg, amr) when they log the call.
  - Recordings are kept privately on the server; only people who may see the client can play them, and
    every play is in the activity log. Call charges are on the company's own telephony account.
- **Calling list** (sidebar): each salesperson's clients in order — late follow-ups, today's, new leads
  never called, then the highest score. Note the result and the next client comes up; tick *Call the next
  client automatically* to dial straight on. Not picked / busy / switched off are tried again tomorrow.
- **Lead score** (0–100): learned from the company's own won and lost deals (which sources win), plus the
  stage, WhatsApp replies, calls picked up, visits, quotations, deal size, hot/cold and how long since the
  last contact. Every lead shows its score with the reasons; the leads list can sort by best score and the
  dashboard shows **Call these now** and a **Where leads come from** chart. It is worked out on the server
  (nightly, and after every call or update); no client data goes to any outside AI service.
- **Reminders**: give a follow-up a time and the salesperson gets an alert 15 minutes before (with a sound
  in the open CRM, a browser notification, and an email if email is set up). A follow-up missed by 30
  minutes alerts the salesperson and their manager once; a follow-up with only a date counts as missed
  after office hours.

## 16. Email and SMS follow-ups

Each **Auto follow-ups** rule now goes by **WhatsApp, email or SMS**:

- **Email**: needs the company email (Company settings → Email). Give a subject and the text; `{name}`,
  `{firm}`, `{city}`, `{rep}`, `{company}` are filled in. Sent only to leads with an email.
- **SMS**: needs an SMS account under Calling & SMS (**MSG91** or **Fast2SMS**). In India every SMS
  must use a **DLT-approved template**: register the template on your DLT portal and with the SMS
  provider, then put its template ID (MSG91: flow ID) in the rule; the blanks are filled in order.
  Use *Send test* on the Calling & SMS page first. SMS charges are on the company's own SMS account.

## 17. HR role

Under **Users**, a person with the role **HR** runs everything about people: employees, documents,
attendance (today, register, corrections), leave and claim approvals, holidays & HR rules and payroll.
HR opens straight on the HR dashboard and **never sees clients, leads, chats, quotations or sales** —
those pages are closed to the role even if a link is typed. HR does not add or change logins (admin does).

## 18. Pharma lead portals

Pharmahopers, TradeMantra, Top10, PharmaFranchiseMart, PharmaBizConnect, Pharma Franchise Kart and
others (Integrations → add): these portals do not offer a public API to everyone, so each one can come in
three ways — (1) **email**: the portal emails every enquiry; switch on *Email inbox* with that mailbox
and leads arrive tagged with the portal; (2) **push link**: if the portal can send leads to a link, give
them the receiving link shown; (3) **API link**: if the portal gives you a lead API link, paste it with
`{from}` and `{to}` where the dates go and the CRM fetches it every few minutes. IndiaMART, TradeIndia,
JustDial, Meta (Facebook & Instagram) lead ads and Google Ads work as in section 7.

## 18b. Field team (MR): daily reports, tour plan, doctors and samples

Sidebar → **Field work**. Admin → **Field work settings**: switch *Our MRs meet doctors and chemists* on
(doctor/chemist list, samples, coverage) or off (the daily report lists your clients), set the visits a month
for class A / B / C, and the 7 PM reminder.

- **Doctors & chemists**: each MR's doctors, chemists, stockists and hospitals (speciality, class, area,
  phone — encrypted), added one by one or from Excel/CSV (Type, Name, Speciality, Class, Clinic, Area, City,
  Phone, Email). The list shows this month's visits against the target, e.g. 2 / 4.
- **Daily report (DCR)**: on the phone, the MR adds each visit (doctor/chemist from the list, a client, or
  someone new), products talked about, samples given, order booked (POB) and remarks; the location is saved
  with the visit. Client check-ins of the day are offered with one tap. Then the area, joint work, remarks and
  tomorrow's plan, and **Send to manager**. Reports can be written for today and the last 3 days.
- **Team daily reports** (managers): who sent, visits, orders; open a report, **Approve** or **Send back**
  with a note. At 7 PM MRs who worked and have not sent get a reminder; at 10 AM managers hear who did not send
  yesterday's report (working days, not on leave).
- **Tour plan**: the month's plan (area, doctors to meet, with whom), sent to and approved by the manager; the
  day's plan shows on the daily report.
- **Samples**: managers give samples to MRs; samples noted in a daily report go down by themselves; nobody
  can give more than they have.
- **Field report** (managers): per MR for the month — reports sent, days missed, visits (doctors, chemists,
  stockists, clients), visits a day, orders, samples and coverage %; Excel.

The HR role does not see any of this (it is client data).

## 19. Licence key (one-time sale)

Every copy of the CRM needs a **licence key** from Solvix Web for the company's website. Without it the
CRM does not open on a real website (on the computer itself — `localhost` — it can be tried without a key).

1. Solvix Web makes the key in **Solvix Key Maker** (a private file kept only by Solvix): company name,
   website (e.g. `crm.company.com`, or `*.company.com` for all its sub-domains), optionally how many
   people may log in and an end date (for demo keys). It can be sent straight on WhatsApp.
2. After the first login the CRM asks the admin for it: **Admin → Licence** → paste → **Save key**.
3. The key is checked on the company's own server; nothing is sent anywhere. The same files copied
   to another website do not open there, and a changed key is refused.
4. When installing by SSH: `php artisan licence:key "SLX1.…"` saves it for the address in `APP_URL`.

**Keep the Key Maker file safe** (Google Drive / pen drive). Whoever has it can make keys. If it is lost,
new keys cannot be made until a new release with a new key pair is installed everywhere.

## 19b. Subscription (optional, Solvix plans)

A company on a monthly or yearly Solvix plan gets a **licence key** from Solvix Web:

1. Admin → **Subscription** → enter the key → **Activate**. One key works on one website.
2. The CRM checks the key once a day (only the key, the CRM's address, an install ID, the version and
   the number of people with a login are sent — **never any client data**).
3. 10 days before the end the admin sees a renew reminder; **Pay / renew** opens a secure Razorpay page
   (UPI, card, net banking, or UPI Autopay for auto-renew). After the end there are 7 grace days; then the
   CRM closes until it is renewed. **Nothing is deleted**, and leads from portals and WhatsApp keep arriving.
4. A new installation without a key runs a 30-day free trial (up to 10 people).

For Solvix Web itself, on its own installation: set `SOLVIX_HUB=true` in `.env` (and leave
`LICENCE_SERVER` empty there). Admin → **Customers & licences** then lists every customer, plan, paid-till
date, last check-in and payments, with the monthly recurring revenue. **Plans & payments setup**: the
plans and prices, and the Razorpay key ID, secret and webhook secret (Razorpay → Webhooks: the URL shown,
events `payment_link.paid`, `subscription.charged`, `subscription.halted`, `subscription.cancelled`).
Payments by UPI/bank/cash are recorded by hand and extend the licence by one period. Customer
installations get `LICENCE_SERVER=https://<your hub address>` in their `.env` (the release zip can carry it).

## 20. Lock it down (Rule 1)

- Put the office's fixed IP (and VPN IP, if any) in `CRM_ALLOWED_IPS` in `.env`, then
  `php artisan config:cache`. The WhatsApp webhook, lead integrations and website form keep working from anywhere.
- Keep *Export leads* off for sales reps (Roles & permissions) unless really needed.
- hPanel daily backups are on; also download a database backup weekly.

## Updating

```sh
php artisan down
# upload and extract the new zip over the old files (keep .env and storage/)
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

## Never

- Never set `APP_DEBUG=true` on a live server.
- Never run `php artisan db:seed --class=DemoSeeder` on a live server (it refuses in production).
- Never share `.env` or commit it to Git.
