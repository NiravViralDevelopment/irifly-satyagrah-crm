# Irifly

Irifly is a CRM for Indian sales teams, from first enquiry to final payment.

Stack: Laravel 13, Inertia v3, React 19, TypeScript, Tailwind CSS 4 and shadcn/ui, starting from Laravel's official React starter kit.

## What this version contains

**Changes in m14:**

- The sign-in pages show the welcome photo (`public\images\login-hero.jpg`) with the Irifly logo at the top and the welcome line below it. Replace that file to change the photo; delete it to go back to the dashboard preview.

**Changes in m13:**

- Fixed: adding a project without a locality crashed while creating its unit cards. Units now take the project's locality, or its city, or its name, and you can change it on each card.
- The sign-in, sign-up and password pages show the form on the left and an Irifly welcome on the right: the logo, "Welcome to your sales office." and a preview of the dashboard. To use a photo there instead, save it as `public\images\login-hero.jpg`. Phones show the form only.

**Changes in m12:**

- Project units are simpler: a new project asks what it sells and how many, nothing else. 50 houses make 50 cards numbered 1 to 50 (named House 1 to House 50). **Add units** carries on after the highest number.
- Each unit has its own **unit number**, separate from its name. Change it with **Change** on the card, **Change number** on its page, or the Unit number field when editing: 12 becomes P2324, and a card still called "House 12" becomes "House P2324". No two units in a project can share a number. Search finds units by number, and "Unit number" sorting puts 2 before 10. Units created before this version keep their names as their numbers.
- **Profile photos:** Settings, Profile, Upload photo. Shown in the menu, on the team list and beside each person's leads, tasks and follow-ups.
- **Group logo:** Settings, Group (owners and admins). Shown at the top of the menu for everyone in the group.
- The landing page leads with the Irifly logo and name.

**Module 1, Dashboard (m11):**

- The dashboard greets you and covers a period you choose: this month, last month, the last 30 days, this quarter or this financial year (April to March). The project chosen in the switcher limits everything on it.
- Headline numbers against the period before: new leads, leads converted (with the share of closed leads that were won), units sold (with units booked and their value) and follow-ups done (with how many are overdue now).
- **Your day:** your overdue and today's follow-ups and tasks, with links to each.
- **Units:** sold, booked, available and rented in the colours used on property cards, the value of each, and a bar per project showing what is left.
- **Leads by week:** new and converted leads for the last 12 weeks, with exact numbers on hover.
- **Pipeline**, **Lead sources** for the period (with how many converted) and **Recent activity** on leads and listings.
- **Team** (owners, admins and managers): each person's open leads, new and converted leads, follow-ups done and overdue follow-ups. Sales agents see only their own figures.
- Units sold counts listings marked sold during the period. A listing created already sold counts in the Units panel but not as a sale in the period.
- The landing page keeps its light colours when the app or the browser uses the dark theme, so the cards over the tower are always readable.

**Changes in m10:**

- A new landing page at http://localhost:8000: a tower whose lit windows are units in their status colours, what Irifly fixes, the property, follow-up and lead screens, the live plans and prices from the console, and a **Book a demo** form. To show a photo behind the top section instead of the plain dusk sky, put a photo you have the rights to at `public\images\landing-hero.jpg`. Contact buttons use the support email and phone from the console's Settings.
- Demo requests are saved and emailed to every platform admin. They appear under **Demo requests** in the console, with call and WhatsApp links and **Mark as contacted**.
- Any unit or listing can be renamed with the pencil beside its name, on its card or its page: unit 12 becomes P2324. Two units in one project cannot share a number, and the change is written to the listing's timeline.
- New projects number units 1, 2, 3 by default (no zero padding); choose 001 or 0001 in Digits.
- Fixed: the project switcher crashed on the Projects page, because that page's own list of projects replaced the switcher's.

**Changes in m9:**

- No GST anywhere: plan prices are what groups pay, and receipts show the amount paid. No free trials: every group starts from a payment.
- New projects ask what they sell and how many units, and create a numbered card for each unit in Properties (see Projects below).
- Listing cards carry a soft wash of their status colour (booked amber, sold green, rented blue, withdrawn grey) beside the status badge. Listings without a price yet say "Price not set".
- The top search bar is gone, and the project switcher at the top of the menu opens properly again.

**Module 10, Task management:**

- A **Tasks** page with everything open, in the order to do it: Overdue, Today, Tomorrow, Next 7 days, Later and No date. Tick a task to mark it done; the Done tab keeps who did it and when.
- **Quick add:** type a task and press Enter, with one tap for today, tomorrow or next week. Or **Add task** for the details: description, priority (low, medium, high, urgent), due date with an optional time, who does it, and the lead, customer or listing it is about.
- Tasks show on their lead's, customer's and listing's pages, where you can add one in a line. A task about a lead or listing joins its project.
- Start a task to mark it in progress, edit it, or delete it (the person who set it, or a manager).
- Managers give tasks to anyone; sales agents keep tasks for themselves and see their own. Filters: priority, given to me, given by me, or one teammate.
- A count of your tasks due today and overdue beside Tasks in the menu. The morning email now lists tasks as well as follow-ups.

**Module 6, Follow-up management:**

- One **Follow-ups** page for every planned call, WhatsApp, meeting or email with leads, customers and inquiries, in tabs: Overdue, Today, Upcoming and Done, grouped by day. Search by name, mobile or note; filter by how and, for managers, by who follows up.
- **Schedule follow-up** from the page (search a lead or customer), from the New menu, or from a customer's or inquiry's page. Quick times: in 1 hour, this evening, tomorrow morning, in 3 days, next week. Managers can hand it to a teammate; agents follow up themselves.
- **Mark done** with an outcome (interested, asked to call back, not reachable, not interested and more) and what happened, and plan the next follow-up in the same step. Call and WhatsApp buttons on every row. Change the time or cancel.
- Everything is written to the lead's, customer's or inquiry's timeline. Following up a new inquiry counts as its first reply. A lead's "next follow-up" on the lists, board and dashboard is its earliest planned follow-up; the lead form and the lead page's follow-up box keep working as before.
- **Reminders:** a red count of your follow-ups due today and overdue beside Follow-ups in the menu, and a morning email at 8:30 India time listing them with your tasks.
- Agents see their own follow-ups; managers and above see the team's. Project limits and the project switcher apply.

**Groups, plans and the platform console:**

Irifly is a multi-tenant, multi-group, multi-project CRM. Each customer company is a **group**. A group has its own team, plan and data, and inside it any number of **projects** (sites), such as Bhavya Group → Bhavya Villa, Bhavya Bungalows.

- **Platform console** at `/admin`, for Irifly staff only (platform admins). Group users who open it get "not found".
    - Overview: monthly recurring revenue, groups by subscription state, money collected over six months, payments waiting to be verified, renewals due in 14 days, lapsed groups, groups by plan and recent activity.
    - Groups: search and filter, and **Add group**: the group's details, its plan and billing, the months paid, extra users, the owner's sign-in, and the first payment taken directly (cash, bank transfer, UPI or cheque).
    - Each group's page: subscription, usage and details; people (add, set password, change role, turn on or off, within the user limit); projects; payments with receipts; module access (each module follows the plan, or is switched on or off for that group alone); and its activity. Actions: record a payment, change plan or dates by hand, edit details, suspend, cancel and reactivate (with a reason the group sees).
    - Payments: payments groups have paid by UPI QR, with their UPI reference and screenshot. Verify (the plan is extended and the group is emailed) or reject with a reason. Printable receipts.
    - Plans: prices (monthly and yearly), users and projects included, modules, on sale or hidden. Changes apply to every group on the plan.
    - Settings: business name and address for receipts, receipt prefix, your UPI ID, grace period, reminder timing, and whether companies may sign up on their own (they pay before using the CRM).
    - Platform admins and an audit log of every change.
- **Plans decide the modules.** Starter (₹1,999 a month, 5 users, 1 project): dashboard, leads, customers, properties, inquiries, follow-ups, tasks. Business (₹3,999, 15 users, 5 projects): adds site visits, agents, deals, documents and reports. Enterprise (₹5,999, 30 users, unlimited projects): every module, including expenses, roles and permissions and branches. Yearly is ten times the monthly price. A module outside the plan shows a lock in the menu and a page saying which plans include it.
- **Subscription page for groups** (owners and admins): current plan, end date, users and projects in use; choose a plan, monthly or yearly, and pay by scanning a **UPI QR** with the amount and reference filled in; then send the 12-digit UPI reference and an optional screenshot. Irifly verifies it and the plan runs on from the current end date, so paying early loses no days. Receipts to print or save as PDF. One UPI reference cannot be used for two payments.
- **Renewals:** a banner shows from 7 days before the end date. After it, a grace period (7 days by default) keeps the CRM open with a red banner; then owners and admins see only the Subscription page and everyone else a paused screen. Data is never deleted. Reminder emails go out 7 days and 1 day before, and the day after a plan ends.
- **Projects:** owners and admins add projects (name, type, stage, locality, RERA number, possession date) up to the plan's limit. When adding one, choose what it sells (flats, houses, villas, shops, offices, plots and more) and how many units: Irifly creates a card in Properties for each, numbered one after another (B001, B002 ...) or by floor (P101 ... P3104), with an optional price, area and BHK for all of them. **Add units** on a project's card adds more later and skips numbers it already has. Rename any unit from its listing. With a project chosen in the switcher, Properties lists its units in number order. Leads, listings and inquiries can belong to a project; a lead or inquiry about a listing takes the listing's project. The **project switcher** at the top of the menu shows one project's leads, board, listings, inquiries and dashboard, or all of them. Managers and agents can be limited to some projects: they then see only those projects' records and group-wide ones.
- **Customers added directly also appear in Leads** as converted leads, or are linked to the lead with the same mobile number.

**Module 2, Lead Management (complete):**

- Leads with every field from the product plan: name, mobile, email, interested property, budget from and to, preferred location, property category, source, status, assigned sales agent, next follow-up and notes.
- Pipeline: New, Contacted, Interested, Site visit, Negotiation, then Converted or Lost (a reason is required for Lost).
- Leads list: status tabs with counts, search by name, mobile, email or location, filters for source, category, agent and follow-up, sorting, and 25 per page.
- Add and edit leads in a side panel. Mobile numbers are checked for 10 digits and duplicates within the company. Budgets are typed in rupees with lakh and crore grouping.
- Lead page: stage path, activity timeline, notes and call logs, status changes, follow-up scheduling and completion, reassignment, Call and WhatsApp buttons.
- Bulk actions: assign, change status or delete many leads at once.
- Import from CSV (with a downloadable template and a report of skipped rows) and export to CSV with the current filters.
- Board view: one column per pipeline stage with counts and budget totals. Drag a card to change its status, or use the card's menu on a phone or keyboard.
- Every change is recorded in the lead's timeline.

**Module 3, Customer Management:**

- Profiles for buyers, sellers, investors, tenants and landlords: mobile and alternate mobile, email, preferred way to contact, address, city and PIN code, occupation, organisation, date of birth, source, relationship manager and notes.
- Requirements: each customer can have several, to buy, rent, sell or rent out, with property type and category, BHK, budget or expected price, area, locations, timeline and home loan. Requirements are active, fulfilled or dropped.
- Customers list: tabs by type with counts, search by name, mobile, email or city, filters for open requirement, city, source and manager, sorting, bulk assign, change type and delete, and CSV import and export.
- Customer page: requirements, notes and call logs, the timeline, linked leads, and Call, WhatsApp and Email buttons.
- A lead becomes a customer when it is marked converted, from its page, the board, bulk actions or an import, or with the "Convert to customer" button. Irifly creates the profile with a first requirement from the lead's details, or links the lead to the customer who already has that mobile number.
- The same roles apply as for leads: sales agents see the customers they manage or added.

**Module 4, Property Management:**

- Listings for sale, rent or lease with every field from the product plan: name, category, type, listing type, status (available, booked, sold, rented, withdrawn), price, location, area, bedrooms, bathrooms, furnishing, parking and description, plus deposit, floor, facing, possession, RERA number, project and owner.
- Each listing gets a reference per company (P-0001, P-0002, ...). Areas can be in sq ft, sq yd, sq m, guntha, acre or hectare.
- Photos: up to 30 per listing, JPG, PNG or WebP up to 10 MB. Irifly fixes phone rotation, removes camera and GPS data, resizes to 1920 pixels and makes a small copy for cards. Choose the cover, reorder and remove photos.
- Listings page: photo cards, status tabs, search, filters for sale or rent, type, BHK, city, price range and agent, sorting, bulk actions, and CSV import and export.
- Matching: each listing shows the customers whose open requirement it fits (type, BHK, budget with 10% room, area and location), with a WhatsApp message ready to send. Each customer requirement shows the listings that fit it.
- Leads can point to the listing they asked about. Everyone in the company sees every listing; sales agents change the listings they manage or added.

**Module 5, Inquiry Management:**

- Record each inquiry (call, walk-in, portal, website, WhatsApp, email and more) with the message, the listing asked about and what the person wants: buy, rent, sell or rent out, property type, BHK, budget and locations. Inquiries are numbered per company (INQ-0001).
- Every inquiry is linked to the customer and lead with the same mobile number. Someone new becomes a lead automatically, so nothing falls through the cracks.
- Status: New, In progress, Resolved, Not interested or Invalid. Irifly records when the first reply happened; logging a call or marking an inquiry as replied counts. New inquiries waiting more than two hours are shown in red, and the page shows the average first-reply time over the last 30 days.
- Each inquiry suggests listings that fit what was asked, and can be saved as a requirement on the customer's profile.
- Leads, customers and listings show their inquiries. Import inquiries from a property portal's CSV export; repeats are skipped.

**Users and roles (basic version of module 14):**

- Owners and admins add people with a name, email, mobile, role and first password, change roles, set a new password, and turn accounts off or back on.
- Turning an account off signs the person out, stops them signing in, and hands their open leads to a teammate (or leaves them unassigned).
- Plan limits: Starter allows 5 active users, Business 15, Enterprise 30. Turned-off accounts do not count.
- Managers can see the team but not change it. Sales agents do not see this page.

**Platform foundations:**

- Groups: Irifly opens each group from the console after the first payment. There is no free trial and no GST. Self sign-up is off by default; if you switch it on in Settings, a new company must choose a plan and pay before it can use the CRM. Every record belongs to one group, and no user can see or change another group's data.
- Roles: owner, admin, manager and sales agent. Owners, admins and managers see every lead; agents see the leads assigned to them or created by them. Only owners, admins and managers can delete, bulk edit, import or export.
- The dashboard shows real lead figures: open leads, new this week, follow-ups due, conversions, pipeline and sources.
- MySQL database.

## Sample logins (after `php artisan migrate:fresh --seed`)

| Email                 | Password | Role                                  |
| --------------------- | -------- | ------------------------------------- |
| test@example.com      | password | Owner (sees all 60 sample leads)      |
| arjun@example.com     | password | Sales agent (sees only his leads)     |
| sneha@example.com     | password | Sales agent                           |
| vikram@example.com    | password | Sales agent                           |
| admin@example.com     | password | Platform admin (opens /admin)         |
| owner@bhavya.example  | password | Owner of Bhavya Group (Business plan) |
| owner@harihar.example | password | Owner of Harihar Developers (Starter) |

These sample accounts are for your own computer only. On a real server, create platform admins with `php artisan irifly:super-admin` (below) and never seed sample data.

## Updating an existing copy to this version

The project folder is `C:\Users\anshp\Projects\irifly-real-estate-crm`. Each version can add database tables; your existing data stays. Stop `composer run dev` with Ctrl+C, then:

```powershell
Expand-Archive -Path "$HOME\Downloads\irifly-real-estate-crm-m28.zip" -DestinationPath "$HOME\Projects" -Force
Set-Location "$HOME\Projects\irifly-real-estate-crm"
npm install
php artisan migrate
php artisan optimize:clear
php artisan test
```

`Expand-Archive -Force` replaces the code and keeps your `.env`, `vendor`, `node_modules` and uploaded photos. Coming from m6 or earlier, the follow-ups migration also turns each open lead's next follow-up into a follow-up record, so nothing planned is lost.

If you have not yet created your platform admin (version m6), do it once. You choose the password when asked; it is not stored anywhere in the code:

```powershell
php artisan irifly:super-admin you@yourdomain.in --name="Your Name"
```

Sign in with that email to land in the console at http://localhost:8000/admin. Go to **Settings** and enter your UPI ID so groups can pay by QR.

Optional sample data (adds to what you have and can be run again):

```powershell
php artisan db:seed --class=SampleProjectsSeeder   # Skyline Heights, Lakeview Towers, Palm Grove for test@example.com's group
php artisan db:seed --class=PlatformSeeder         # admin@example.com plus Bhavya Group and Harihar Developers
php artisan db:seed --class=SampleFollowUpsSeeder  # done follow-ups with outcomes and some with customers
```

Renewal reminders run every morning at 9:00 India time, and each person's follow-ups and tasks email at 8:30. While developing, keep this running in a second PowerShell window (emails go to `storage\logs\laravel.log` until you set up mail in `.env`):

```powershell
php artisan schedule:work
```

To start again with fresh sample data, run `php artisan migrate:fresh --seed` instead of `php artisan migrate`. This deletes everything in the database, including accounts you created.

## Set up MySQL (once)

```powershell
winget install Oracle.MySQL
```

When the installer finishes, open **MySQL Configurator** from the Start menu. Choose "Development Computer", set a root password (remember it), keep port 3306, and let it run MySQL as a Windows service. Laravel creates the `irifly` database itself on the first migration.

## Set up on Windows (PowerShell)

### 1. Install the tools once

1. **PHP and Composer**: install Laravel Herd for Windows from https://herd.laravel.com/windows. In Herd's settings, choose PHP 8.5 (8.4 also works).
2. **Node.js** (22 LTS or newer) and **Git**:

```powershell
winget install OpenJS.NodeJS.LTS
winget install Git.Git
```

Close PowerShell, open a new window, and check each tool prints a version:

```powershell
php -v
composer -V
node -v
npm -v
git --version
```

### 2. Install the project

```powershell
Expand-Archive -Path "$HOME\Downloads\irifly-real-estate-crm-m28.zip" -DestinationPath "$HOME\Projects"
Set-Location "$HOME\Projects\irifly-real-estate-crm"

composer install
npm install

Copy-Item .env.example .env
php artisan key:generate
# Open .env and set DB_PASSWORD to your MySQL root password, then:
php artisan migrate --seed
php artisan irifly:super-admin you@yourdomain.in --name="Your Name"
```

### 3. Run it

```powershell
composer run dev
```

Open http://localhost:8000. Group users land on their dashboard; platform admins land in the console at /admin. Press Ctrl+C to stop. Run `php artisan schedule:work` in a second window for renewal reminders.

**On a live server**, add one scheduled task (cron on Linux, Task Scheduler on Windows) that runs `php artisan schedule:run` every minute, set real mail settings (`MAIL_*`) in `.env`, and set `APP_ENV=production` and `APP_DEBUG=false`.

### 4. Check it

```powershell
npm run test:js                              # formatter unit tests
php artisan test                             # Laravel tests
php artisan wayfinder:generate --with-form   # typed routes, needed before the type check
npm run types:check                          # TypeScript
```

### 5. Start version control

```powershell
git init
git add .
git commit -m "Irifly F1: design system theme on the Laravel 13 React starter kit"
```

Commit `composer.lock` and `package-lock.json`. They are created by the first install and pin every package version.

## Where things live

| Path                                       | What                                                                    |
| ------------------------------------------ | ----------------------------------------------------------------------- |
| `resources/css/app.css`                    | Irifly tokens (light and dark) and their mapping to shadcn/ui variables |
| `app/Http/Controllers/Leads/`              | Lead pages, status, assignment, follow-ups, notes, bulk actions, CSV    |
| `app/Actions/Leads/`                       | Lead business rules: save, change status, assign, import                |
| `app/Policies/LeadPolicy.php`              | Who may see and change which leads                                      |
| `app/Models/Concerns/BelongsToCompany.php` | Keeps every query inside the user's group                               |
| `app/Models/Concerns/BelongsToProject.php` | Project filter and per-person project limits                            |
| `app/Http/Controllers/Admin/`              | Platform console: groups, payments, plans, settings, admins, audit log  |
| `app/Http/Controllers/Account/`            | A group's Subscription and Projects pages                               |
| `app/Actions/Platform/`                    | Create group, request, submit, verify and apply payments                |
| `app/Support/Subscription.php`             | Awaiting payment, active, grace, expired: who may use the CRM           |
| `app/Http/Middleware/RequireModule.php`    | Locks modules outside the group's plan                                  |
| `tests/Feature/Platform/`                  | Tests for the console, subscriptions and projects                       |
| `resources/js/pages/admin/`                | Platform console pages                                                  |
| `tests/Feature/Leads/`                     | Automated tests for Lead Management                                     |
| `resources/js/pages/leads/`                | Leads list and lead page                                                |
| `resources/js/lib/format.ts`               | Indian money, date and phone formatting                                 |
| `resources/js/components/ui/`              | shadcn/ui primitives (restyled in step F2)                              |
| `resources/js/layouts/`                    | App, auth and settings layouts (rebuilt in step F3)                     |
| `resources/js/pages/`                      | Inertia pages                                                           |
| `public/images/irifly-mark.png`            | The logo                                                                |

## Design rules

The Irifly design system is the source of truth for colour, type, spacing and components. In short: `tide` blue is the only action colour; `shoal` teal means realised value only (paid, won, booked); the teal-to-blue "wing sweep" gradient fills progress toward money and nothing else; sentence case everywhere; amounts in lakhs and crores with tabular figures.

## m15 — Customers follow the project

- `customers.project_id` (migration `2026_12_07_060000`): existing customers take the project of their latest lead; the rest stay group-wide.
- Customers list, city filter, CSV export, global search and the listing-owner picker now filter by the project chosen in the switcher.
- New customers (added, imported, or converted from a lead) get the current project, or the lead's project.
- Toasts appear at the top of the screen.
- Fix: a saved project that no longer exists no longer crashes every page.

## m16 — Who booked, bought or rented a listing

- `properties.deal_customer_id` and `deal_at` (migration `2026_12_07_070000`).
- Marking a listing Booked, Sold or Rented now requires a customer. It shows on the listing ("Sold to ...", link to the customer), on its card, and on the customer's page under "Properties booked, bought or rented", plus a customer timeline entry.
- Going back to Available or Withdrawn clears the customer. The customer can be changed while the status stays the same.
- Bulk status change and the new-listing form only offer Available and Withdrawn, since the other three need a customer each.
- Edit button on every row of the Customers list.

## m17

- The customer picker when marking a listing booked, sold or rented shows only customers of that listing's project.
- Customers list: bulk "Move to project…" (or back to the whole group) for selected customers.

## m18 and m19

- Sidebar badges for Follow-ups and Tasks now count only the project chosen in the switcher, matching the lists they link to.
- ProjectSeeder links customers, follow-ups and tasks to their project, not just listings, leads and inquiries, so sample data is consistent across every module.

## m19 — Project units in the sample data

- `ProjectSeeder` now generates one unit card per unit of each sample project (Skyline Heights 88 flats, Lakeview Towers 120 flats, Palm Grove 24 villas), priced and sized, with two renumbered to a builder's own scheme (A-101, A-102) and four already sold or booked to sample buyers.
- It skips a project that already has units, so re-running it adds nothing.

## m20 — Forgotten password by email code

- `/forgot-password` now sends a six-digit code instead of a link. The code is hashed, lives 15 minutes, survives five wrong guesses, and asking again replaces it.
- New page `auth/reset-password-code` takes the code and the new password, then signs the person in.
- The answer never says whether an email has an account, so the page cannot be used to find accounts. Inactive accounts get nothing.
- Throttled: 5 code requests and 10 reset attempts per 10 minutes per IP.
- Table `password_codes` (migration `2026_12_07_150000`). Fortify's reset-link routes stay as a fallback.
- Needs working SMTP in `.env`. With `MAIL_MAILER=log` the code only lands in `storage/logs/laravel.log`.

Changing someone's password as a super admin was already there: Admin, Groups, open the group, the people table, row menu, "Set a new password".

## m21 — Static analysis

PHPStan (level 7) had 193 errors, almost all pre-existing. Fixed in groups:

- `?->` before `??` dropped where the access is a property (`??` already handles null). Method calls keep their `?->`, because a call on null is a fatal error that `??` does not suppress.
- `find($mixed)` widened to `Model|Collection`; every such lookup now casts its id to `int`.
- Models moved from `Illuminate\Support\Carbon` to `Carbon\CarbonInterface`, matching the app's immutable dates.
- `match` over a validated value gained a `default` arm; unknown values do nothing rather than falling through.
- CSV downloads check `fopen` before writing.
- Methods promising `list<...>` now return one, via `array_values`.
- Assorted type hints: `$meta`, `relate()`, `TaskRequest::deadline()`, `User::$last_login_at`, raw dashboard rows.

Delete `routes/demo.php` if your copy still has it. It refers to a class that no longer exists, and nothing loads it.

## m22 — Sales and bookings (module 9)

The Deals placeholder is now a working module, covering items 38 to 47 of the
sales list. Everything is additive: no existing table or row changes.

- `bookings` and `booking_activities` (migration `2026_12_08_100000`).
- A sale ties one unit to one customer, with the agreement value, discount and
  reason, other charges, and the net value kept in paise.
- Token payment: amount, date, mode (cash, cheque, UPI, transfer, card, draft,
  loan) and the cheque or transaction number.
- Agreement date and number, registry date, and a stage path from Booked to
  Agreement to Registered.
- Cancellation with a reason, an optional refund, and the unit freed for sale.
- One live sale per unit, so two agents cannot sell the same flat. Cancelling
  releases it.
- The unit follows the sale: booking marks it Booked against that customer,
  registering marks it Sold, cancelling marks it Available.
- Visibility matches leads: managers see every sale in their projects, agents
  see their own.
- Part of every plan, Starter included (migration `2026_12_08_110000` adds it to Starter
  without touching anything else set on the plan).

Fixed after the first test run: money was being saved as rupees rather than
paise (the request now has a `bookingData()` method like listings do), the
cancel form rejected "1,50,000", and three platform tests still expected
`/deals` to be a placeholder.

Plan placement for the modules still to come: Loan and payments on Business
and up; Construction and materials on Enterprise only.

## m23 — Sales overview, targets and team performance (38, 48, 49)

Finishes the Sales group. New page **Sales overview** under Sales in the sidebar.

- Period picker (this month, last month, 30 days, quarter, financial year) and
  the project switcher, as on the main dashboard.
- Four figures against the period before: sales, sales value, token received,
  cancellations.
- Sales value by month for twelve months, with count and value on hover and a
  table for screen readers.
- Sales by project, when "All projects" is chosen.
- Team performance: each sales person's sales, value, token and cancellations,
  and how far they are against target, coloured behind, close or met.
- Targets: a value and a unit count per person per month, set for the whole
  team in one sheet by owners, admins and managers. Leaving both blank removes
  a target. Targets belong to a person, so they count sales in every project.
- Agents see their own figures and target only.
- Table `sales_targets` (migration `2026_12_08_120000`). Additive.

## m24 — Payment tracking for bookings

Every rupee on a sale, from token to the last instalment. Part of Bookings, so on
every plan. The bank-loan module is set aside for now.

- `booking_payments` and `booking_installments` (migration `2026_12_08_130000`).
  Any token already on a live sale is copied in as that sale's first receipt;
  nothing else changes.
- Payments received: each gets a receipt number (RCT-0001), date, mode, cheque or
  transaction number and bank. Cheques and drafts start as awaiting clearance and
  can be marked cleared or bounced. Only cleared money counts as paid.
- The token on the sale form is kept in step with its receipt: change it there and
  the receipt follows; clear it and the receipt goes.
- Payment schedule: instalments with amounts and due dates, entered by hand or from
  a preset split (10/20/70, construction-linked, 30/70) that always adds up to the
  net value exactly. A schedule cannot exceed the net value.
- Payments are applied to the schedule oldest first, so each instalment reads as
  paid, part-paid, overdue or upcoming (`App\Support\BookingLedger`).
- Each sale shows paid, balance, overdue, cheques awaiting clearance and the next
  instalment due.
- Bookings list: paid and balance per sale, total collected and outstanding, and a
  filter for sales with overdue instalments.
- Sales overview: "Token received" is now "Collected", every cleared payment in the
  period; the team table shows each person's collections.
- Removing a receipt is for managers only, and is meant for entries made by mistake.

Fixed: the comparison under money figures on Sales overview showed raw paise
("2700000000 fewer than last month"). It now reads "₹2.70 Cr less than last month".

## m25 — Construction, part one: site progress (88, 89, 90, 91, 92, 97, 99, 100)

Everything that happens on site: the stages of work, how far each has got, who is
doing it, what the labour and the site costs come to, and the checks on finished
work. **Enterprise plan.** Materials, stock and purchasing follow in part two.

Only owners, admins and managers can open Construction; agents cannot. Everything
on these pages follows the project switcher: pick a project and you see that
project's site, pick **All projects** and you see the whole group's.

- **Site overview** (`/construction`) — progress per project, stages running,
  stages late, labour cost and site spend this month and overall, what is due in
  the next 30 days, and the checks that need action. Spend is broken down by
  category.
- **Site progress** (`/construction/milestones`) — the stages of a project
  (excavation, plinth, slabs, finishing) each with a planned start and end, a
  contractor, a weight and a percentage done. Progress is reported against a
  stage with a date and a note, and every report is kept, so a stage carries its
  own history. Reporting 100% marks the stage done and dates it; reporting
  anything above 0 on a stage that had not begun marks it running and dates its
  start.
  A project's overall progress is weighted: a stage with weight 9 counts nine
  times a stage with weight 1.
- **Quality checks** sit on the same page: a check has a date, a result (passed,
  needs rework, failed or still open), who inspected, the findings and an
  optional recheck date. Anything not passed shows on the overview until it is.
- **Contractors and vendors** (`/construction/parties`) — trade, contact person,
  mobile, email, GSTIN, city and notes. A contractor can be put against a stage
  and against a day's labour; a vendor against a site expense. Names are unique
  within a group. Removing one keeps the work already recorded against it.
- **Site log** (`/construction/log`) — two tabs.
    - **Labour:** a day's hands on site — skilled and unskilled counts with their
      day rates. The day's cost is worked out for you (4 skilled at ₹850 plus 10
      unskilled at ₹600 is ₹9,400) and can be tied to a stage and a contractor.
    - **Site expenses:** equipment, transport, utilities, permits, professional
      fees and the rest, each with a reference (SEX-0001), a bill number, how it
      was paid and the vendor it went to.
      Both can be filtered by date, and the totals at the top cover everything in
      view of the current project.

New tables only — `construction_parties`, `construction_milestones`,
`milestone_updates`, `quality_inspections`, `labour_entries` and `site_expenses`
(migration `2026_12_08_150000`). Nothing already in your database is touched.

Money is stored in paise, as everywhere else: enter whole rupees and `50,000` or
`50000` both work.

## m26 — Construction, part two: materials and purchasing (93, 94, 95, 96, 98)

What the site buys, what it holds and what it uses. **Enterprise plan**, like the
rest of Construction, and the same rule applies: pick a project in the switcher
and you see that site's stock, pick **All projects** and you see the group's.

- **Materials** (`/construction/materials`) — the catalogue: name, code, HSN,
  what it is sold in (bags, tonnes, brass, nos and the rest), its usual rate and
  the level it should be reordered at. The catalogue is the group's and is
  shared across projects; the stock figures beside it are the project's.
  A material at or below its reorder level reads **Low**, on this page, on the
  stock page and on the site overview.
- **Stock on site** (`/construction/stock`) — what the site holds now, and every
  entry behind it: deliveries taken in, material issued to the work, material
  returned to store, and adjustments after a count. Nothing is ever recalculated
  in place: the balance of any material is the entries added up, so it can
  always be explained.
- **Material issue and return** are two of those entries. Issuing to the work can
  be tied to a stage and to whoever took it. The site cannot issue more than it
  holds; the form says what is left.
- **Costing** follows the usual site practice, the weighted average: 100 bags at
  ₹400 and 100 at ₹420 means every bag issued costs ₹410, and the cost is worked
  out and stored when the entry is made, so later entries never change it.
  Issuing the lot takes the whole value with it, leaving no rounding behind.
- **Purchase orders** (`/construction/purchases`) — an order has a vendor, a
  date, a wanted-by date, its materials with quantities and rates, tax and
  freight. It starts as a **draft**, goes to **sent**, and moves itself to
  **part received** and then **received** as deliveries arrive.
- **Deliveries** are taken against an order line by line. What arrives goes onto
  the site's stock at the order's rate, with the challan number on it, and never
  more than the line still has outstanding. An order with deliveries against it
  cannot be removed, only cancelled, and what had already arrived stays on site.
- Each material has its own page: what is on site, what it is worth, the average
  rate, what has been taken in and issued, and its whole history.

Quantities are kept as whole thousandths of a unit, the way money is kept in
paise, so 12.5 bags is exact. Enter them as you would say them: `250`, `12.5`
and `1,250` all work.

New tables only — `materials`, `purchase_orders`, `purchase_order_items` and
`stock_movements` (migration `2026_12_08_170000`). Nothing already in your
database is touched.

### m25b and m25c, folded in

The public landing page returned a 500 once Construction was added to the
Enterprise plan: the pricing table's short-name list had no entry for it. Added,
and the list now falls back to the module's own name, so a module put on a plan
without a short name can never break the page again. "Sales and bookings" also
reads properly there now instead of "deals".

### m26b — fix

Placing a purchase order failed on the server: a new order did not carry its
status when its lines were totalled. It now starts as a draft in code rather than
relying on the database default.

## m27 — Reports

Six reports at `/reports`, on the **Business and Enterprise** plans (they were
already in those plans; Starter groups see the upgrade page). Every report
follows the project switcher and the period picker (this month, last month,
last 30 days, this quarter, this financial year), and every one downloads as a
CSV that opens cleanly in Excel: UTF-8, money in rupees with two decimals, and
any cell starting with `=`, `+`, `-` or `@` made safe so it cannot run as a
formula.

| Report       | What it shows                                                                                                                                                                                                                                 | Download                                     |
| ------------ | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------- |
| Leads        | New leads, conversions, losses and win rate against the period before; leads by source with how many converted; where the period's leads stand now; why leads were lost                                                                       | Leads by source                              |
| Sales        | Sales booked and their value against the period before, the average sale, discounts, cancellations and refunds; by project; by sales person; the list of sales                                                                                | Every sale in the period                     |
| Collections  | Money received, cheques awaiting clearance and bounced payments; received by mode; money owed today and how much falls due in 30 days; overdue money aged 1 to 30, 31 to 60, 61 to 90 and over 90 days; the overdue sales, longest late first | Receipts in the period; all dues today, aged |
| Inventory    | Units per project by status, with unsold stock and booked or sold units at listed prices. Always as of today                                                                                                                                  | Units by project                             |
| Team         | Per person: new leads, conversions, open leads, follow-ups done and overdue, tasks done, sales and their value. Agents see only their own row                                                                                                 | The team table                               |
| Construction | Enterprise, for everyone but agents. Cost of work per project (labour, site expenses and material issued at its average cost), purchase orders placed, progress today, and site expenses by kind                                              | Cost by project                              |

Each report appears only when the plan has the module it reads from: no Sales
or Collections without sales and bookings, no Inventory without properties.

A few definitions, so the numbers can be explained:

- **Win rate** is leads converted divided by leads converted plus leads lost, in
  the period.
- **Leads by source** follows the leads that came in during the period, and
  where each one stands today.
- **Overdue** money is what is still owed on instalments whose due date has
  passed. Payments settle the oldest instalment first. Money owed on a sale with
  no schedule cannot be aged and is shown separately.
- **Cost of work** counts material when it is issued to the work. Material
  bought and still in the store is stock, not cost.

No migration in this release.

### m27b — fix

Static analysis requires a fixed string in `selectRaw()`. The report helpers'
column parameters are now typed `literal-string`, which every caller already
passes. No behaviour changed.

## m28 — Demo data for every section

One command fills a demo group so every screen looks like a CRM in use:

```bash
php artisan irifly:demo-data demo@irifly.com
```

It shows what the group has now, asks before changing anything, then fills
each section that is empty and leaves alone any section that already has data.
Running it twice adds nothing twice.

| Section                                                | What it adds                                                                                                                                                                                                                                                               |
| ------------------------------------------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Team                                                   | A sales manager and three agents. Each has a long random password, so none of them can be signed in to                                                                                                                                                                     |
| Leads                                                  | 60 leads over the last six weeks, every stage from new to converted and lost, with their call and status history                                                                                                                                                           |
| Customers, properties, inquiries, projects, follow-ups | The same sample sets as the local seeders, with three projects and their units                                                                                                                                                                                             |
| Tasks                                                  | 14 tasks: some late, several due today, the rest this week, a few done                                                                                                                                                                                                     |
| Sales and payments                                     | 11 sales across the three projects: on-time buyers, buyers behind by weeks or months, a cheque waiting to clear, a bounced cheque, a sale paid by a home loan and registered, a sale with no schedule yet, and a cancellation with a refund                                |
| Sales targets                                          | Monthly targets for each person, this month and the two before                                                                                                                                                                                                             |
| Construction                                           | Contractors and vendors, 16 stages over two sites with progress reports (one running late), six weeks of labour, site expenses, quality checks, a materials catalogue, purchase orders in every state, deliveries, material issued to the work, a return and a stock count |

Every date is relative to the day it runs, so the dashboard, reports and
overdue lists all look current.

It refuses a group whose name and owner email do not contain "demo", so sample
records never mix with a real customer's data; `--any-group` overrides that.
Construction, tasks and reports only show if the group's plan includes them:
put the demo group on Enterprise in the super admin to show everything.

The lead seeder no longer uses the model factory, because production installs
have no Faker.

## m29 — Site visits, documents and expenses; agent module removed

Three modules from the plan are now built. "Agent management" is taken off
the product for now: it no longer appears in the menu, on the pricing table,
in the plan editor or on the subscription page, and a migration removes it
from every plan and group switch. Nothing else in the plans changes.

### Site visits (Business and Enterprise)

`/site-visits`: today, upcoming, "to update" (time passed, nothing
recorded), visited and missed. Schedule a visit for a lead or customer,
optionally for a particular unit, with the number of people, whether we pick
them up, and who takes them. Afterwards record "Visited" with how keen they
were (ready to book, interested, still deciding, not interested) and what they
said, or mark that they did not come or that it was cancelled.

- Each step goes on the lead's or customer's timeline.
- A lead that has visited moves to the "Site visit" stage, unless it is
  already in negotiation, converted or lost.
- Lead and customer pages have a Site visits panel to schedule from there.
- Agents see and record their own visits; managers see everyone's.

### Documents (Business and Enterprise)

`/documents`, plus a Documents panel on every lead, customer, listing and
sale. Upload a PDF, photo, Word, Excel, CSV or text file up to 10 MB, give it a
kind (agreement, identity proof, receipt, approval, plan and so on) and an
optional "valid till" date; expired documents are flagged.

- Files are stored on the private disk (`storage/app/private/documents/{group}/`)
  under random names, never in `public/`. They are opened through the app,
  which checks the person may see the record first.
- Agents see files on their own leads, customers and sales, every listing's
  files and group files. Group-wide files (no record) are added by managers.
- Removing a document deletes the file from disk.
- Hosting limit: PHP `upload_max_filesize` and `post_max_size` must be at
  least 12M for 10 MB files. Check them in hPanel > Advanced > PHP
  configuration if uploads fail.

### Expenses (Enterprise)

`/expenses`: office, marketing, brokerage, rent, travel and other spending,
month by month, with the bill attached. Site costs stay in Construction.

- A manager's or owner's expense is approved as it is saved. A sales agent's
  claim waits for a manager, who approves it or rejects it with a reason; the
  agent can fix a rejected claim and it goes back for approval.
- Totals for the month count approved expenses only, compared with the month
  before, with a breakdown by category.
- "Download CSV" exports the list as filtered on screen.

### Demo data

`irifly:demo-data` now also adds 15 site visits, sample PDF documents (each
marked as a sample) and three months of expenses with two claims waiting for
approval.

### Tests

`tests/Feature/SiteVisits/SiteVisitTest.php`,
`tests/Feature/Documents/DocumentTest.php`,
`tests/Feature/Expenses/ExpenseTest.php`, and the demo-data test counts the
new sections.

## m30 — New logo everywhere, and the unit grid

### Logo

The full Irifly Technologies logo (`public/images/irifly-logo.png`, made
transparent from the supplied artwork) replaces the bird-plus-name everywhere:
the menu, the super admin console, sign-in pages, the landing page header,
hero and footer, and payment receipts. On dark grounds it sits on a white tile
so the navy lettering stays readable. When the menu is folded to icons, the
bird alone is shown. Favicons keep the bird.

### Unit grid (`/units`, with Properties)

Every unit of a project on one screen, coloured by status: available (blue),
booked (amber), sold (green), rented, withdrawn (grey).

- Units are grouped by block, read from the unit number ("B-101", "B101" and
  "B 101" are block B; "T2/1203" is T2). Numbers without a block are grouped
  by unit type.
- Where most units in a block have a floor set, the block is drawn floor by
  floor, top floor first, like the building.
- Each tile shows the number, BHK or type, and the price, or the customer for
  booked and sold units.
- Click a status to fade the rest; search by unit number or customer name.
- Click a unit for its details, its sale, a link to the listing, and
  "Record a sale for this unit", which opens the sale form with the unit
  already chosen.
- Choosing a project on the grid also switches the project in the switcher.
