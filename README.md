# Irifly

Irifly is a CRM for Indian sales teams, from first enquiry to final payment.

Stack: Laravel 13, Inertia v3, React 19, TypeScript, Tailwind CSS 4 and shadcn/ui, starting from Laravel's official React starter kit.

## What this version contains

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

- Companies: each sign-up creates a company workspace. Every lead belongs to one company, and no user can see or change another company's data.
- Roles: owner, admin, manager and sales agent. Owners, admins and managers see every lead; agents see the leads assigned to them or created by them. Only owners, admins and managers can delete, bulk edit, import or export.
- The dashboard shows real lead figures: open leads, new this week, follow-ups due, conversions, pipeline and sources.
- MySQL database.

## Sample logins (after `php artisan migrate:fresh --seed`)

| Email              | Password | Role                              |
| ------------------ | -------- | --------------------------------- |
| test@example.com   | password | Owner (sees all 60 sample leads)  |
| arjun@example.com  | password | Sales agent (sees only his leads) |
| sneha@example.com  | password | Sales agent                       |
| vikram@example.com | password | Sales agent                       |

## Updating an existing copy to this version

This version adds database tables. Your existing data stays. Stop `composer run dev` with Ctrl+C, then:

```powershell
Expand-Archive -Path "$HOME\Downloads\irifly-m5.zip" -DestinationPath "$HOME\Projects" -Force
Set-Location "$HOME\Projects\irifly"
php artisan migrate
php artisan db:seed --class=SampleInquiriesSeeder
php artisan optimize:clear
php artisan test
composer run dev
```

If you are coming from a version before module 4, also run `php artisan storage:link` once so listing photos show.

The sample commands add records to your current data and can be run again safely:

```powershell
php artisan db:seed --class=SampleCustomersSeeder
php artisan db:seed --class=SamplePropertiesSeeder
php artisan db:seed --class=SampleInquiriesSeeder
```

To start again with fresh sample data (60 leads, 16 customers, 18 listings and 12 inquiries), run `php artisan migrate:fresh --seed` instead of `php artisan migrate`. This deletes everything in the database, including accounts you created.

From an older version (before MySQL), first install MySQL (see "Set up MySQL" below), then point `.env` at it and rebuild the database. Replace `YOUR_PASSWORD` with the MySQL root password you chose:

```powershell
Expand-Archive -Path "$HOME\Downloads\irifly-m5.zip" -DestinationPath "$HOME\Projects" -Force
Set-Location "$HOME\Projects\irifly"
$lines = Get-Content .env | Where-Object { $_ -notmatch '^#?\s*DB_' }
$lines += 'DB_CONNECTION=mysql','DB_HOST=127.0.0.1','DB_PORT=3306','DB_DATABASE=irifly','DB_USERNAME=root','DB_PASSWORD=YOUR_PASSWORD'
$lines | Set-Content .env
composer install
npm install
php artisan config:clear
php artisan migrate:fresh --seed
composer run dev
```

When `migrate:fresh` asks whether to create the `irifly` database, answer **yes**.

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
Expand-Archive -Path "$HOME\Downloads\irifly-m5.zip" -DestinationPath "$HOME\Projects"
Set-Location "$HOME\Projects\irifly"

composer install
npm install

Copy-Item .env.example .env
php artisan key:generate
# Open .env and set DB_PASSWORD to your MySQL root password, then:
php artisan migrate --seed
```

### 3. Run it

```powershell
composer run dev
```

Open http://localhost:8000, register a user, and you land on the dashboard. Press Ctrl+C to stop.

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
| `app/Models/Concerns/BelongsToCompany.php` | Keeps every query inside the user's company                             |
| `tests/Feature/Leads/`                     | Automated tests for Lead Management                                     |
| `resources/js/pages/leads/`                | Leads list and lead page                                                |
| `resources/js/lib/format.ts`               | Indian money, date and phone formatting                                 |
| `resources/js/components/ui/`              | shadcn/ui primitives (restyled in step F2)                              |
| `resources/js/layouts/`                    | App, auth and settings layouts (rebuilt in step F3)                     |
| `resources/js/pages/`                      | Inertia pages                                                           |
| `public/images/irifly-mark.png`            | The logo                                                                |

## Design rules

The Irifly design system is the source of truth for colour, type, spacing and components. In short: `tide` blue is the only action colour; `shoal` teal means realised value only (paid, won, booked); the teal-to-blue "wing sweep" gradient fills progress toward money and nothing else; sentence case everywhere; amounts in lakhs and crores with tabular figures.
