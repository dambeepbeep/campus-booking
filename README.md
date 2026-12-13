<div align="center">

# 🏫 Ruang

### Campus facility booking and maintenance reporting, in one place

**Find a room, request a time slot, and report what's broken. Staff review bookings and track repairs from the same app.**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)
![Flux UI](https://img.shields.io/badge/Flux%20UI-2-18181B)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white)
![Three.js](https://img.shields.io/badge/Three.js-3D%20hero-000000?logo=threedotjs&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Pest](https://img.shields.io/badge/Tests-Pest-F472B6)

</div>

![Ruang landing page](docs/screenshots/landing.jpg)

---

## 📑 Table of Contents

- [About](#-about)
- [Features](#-features)
- [Screenshots](#-screenshots)
- [Roles and Permissions](#-roles-and-permissions)
- [How It Works](#-how-it-works)
- [Tech Stack](#-tech-stack)
- [Database Schema](#-database-schema)
- [Getting Started](#-getting-started)
- [Testing and Code Quality](#-testing-and-code-quality)
- [Team](#-team)
- [License](#-license)

---

## 📌 About

*Ruang* means "space" or "room" in Malay. On many campuses, booking a lab or lecture hall still happens through forms, chat messages, or a person at a counter, and broken projectors or leaking air conditioners are reported the same way. Requests get lost, two groups book the same room, and nobody can see whether a repair is being handled.

Ruang puts both jobs in one web app:

- **Students and lecturers** browse facilities, request a time slot, and report problems.
- **Staff** approve or reject booking requests and move maintenance reports from *Open* to *In progress* to *Resolved*.
- **Admins** manage the list of facilities and categories.

---

## ✨ Features

### 🏢 Facilities and categories
- Facilities have a name, location, capacity, description, category, and an active/inactive status.
- Search facilities by name, location, or description, and filter by active or inactive.
- Admins can create, edit, activate/deactivate, and delete facilities and categories.
- Safe deletes: a facility with pending or approved bookings can't be deleted, and a category that still has facilities can't be deleted.

### 📅 Bookings
- Request a facility for a start and end time with a stated purpose. New requests start as **Pending**.
- **Double-booking prevention:** a request is refused if it overlaps another pending or approved booking for the same facility. The check runs inside a database transaction with a row lock, so two people submitting at the same moment can't both get the slot.
- Inactive facilities can't be booked.
- Users can edit or delete their own booking while it is still pending and hasn't started yet.
- Search your bookings by purpose or facility name, filter by status, with pagination.

### ✅ Booking review (staff and admins)
- A **Pending requests** section on the Bookings page shows the requester, facility, time, and purpose.
- One-click **Approve** or **Reject**, recording who reviewed it.
- **Stale-decision protection:** each review carries a fingerprint of the booking. If the booking changed or another reviewer already decided, the second decision is rejected instead of overwriting the first.

### 🔧 Maintenance requests
- Report a problem with a title, facility, priority (Low, Medium, High), and description.
- Track status as **Open → In progress → Resolved**; the resolved time is recorded automatically.
- Staff and admins see every report and can change its status. Regular users see only their own reports and can edit or delete them while they're still open.
- Search by title and filter by status with tabs.

### 🏠 Dashboard and landing page
- Dashboard with your next five upcoming bookings and recent maintenance reports. Staff see the latest open and in-progress reports across campus.
- Landing page with an interactive 3D campus illustration built with Three.js (drag to rotate).

### 🔐 Accounts and security
- Registration, login, password reset, and email verification (Laravel Fortify).
- Two-factor authentication with recovery codes, and **passkey** (WebAuthn) sign-in.
- Profile, appearance (light/dark), and security settings pages.
- Every action is checked server-side by Laravel policies, not only hidden in the UI.

---

## 📸 Screenshots

| Booking review | Maintenance requests |
|---|---|
| ![Pending booking requests with Approve and Reject buttons](docs/screenshots/bookings.jpg) | ![Maintenance request list with status filters](docs/screenshots/maintenance.jpg) |

*Screenshots use made-up demo data.*

---

## 👥 Roles and Permissions

Every account has one role: `user` (default), `staff`, or `admin`.

| Action | User | Staff | Admin |
|---|:-:|:-:|:-:|
| Browse facilities and categories | ✅ | ✅ | ✅ |
| Create, edit, delete facilities and categories | | | ✅ |
| Request a booking | ✅ | ✅ | ✅ |
| Edit or delete own pending, future booking | ✅ | ✅ | ✅ |
| Approve or reject booking requests | | ✅ | ✅ |
| Report a maintenance problem | ✅ | ✅ | ✅ |
| See all maintenance reports and change status | | ✅ | ✅ |
| Delete any maintenance report | | | ✅ |

Rules live in `app/Policies/` and are enforced by Laravel's `Gate` before each action runs.

---

## 🏗️ How It Works

Ruang is a server-rendered Laravel app. Pages are Livewire components, so the UI updates without a separate JavaScript frontend or API.

```mermaid
flowchart LR
    A["🌐 Browser"] --> B["⚡ Livewire page<br/>(Blade + Flux UI)"]
    B --> C["🛡️ Policy check<br/>(Gate)"]
    C --> D["⚙️ Action class<br/>(business rules)"]
    D --> E[("🗄️ Database<br/>SQLite / MySQL")]
```

Business rules sit in small single-purpose **action classes** (`app/Actions/`), not in the page components. This keeps them testable on their own.

### Booking request flow

```mermaid
flowchart TD
    A[User picks facility, time and purpose] --> B[Policy: may this user create a booking?]
    B --> C[Start DB transaction, lock facility row]
    C --> D{Facility active?}
    D -- No --> X[Show error]
    D -- Yes --> E{Overlaps a pending or<br/>approved booking?}
    E -- Yes --> X
    E -- No --> F[Save booking as Pending]
    F --> G[Staff approves or rejects]
    G --> H{Still pending and<br/>fingerprint matches?}
    H -- No --> Y[Decision refused, page refreshes]
    H -- Yes --> I[Status + reviewer saved]
```

### Project structure

```text
app/
├── Actions/          # Business rules: Bookings, Facilities, Categories, Maintenance, Fortify
├── Enums/            # BookingStatus, MaintenanceStatus, MaintenancePriority, UserRole
├── Livewire/Forms/   # Form objects with validation
├── Models/           # User, Facility, Category, Booking, MaintenanceRequest
└── Policies/         # Who can do what
resources/
├── views/pages/      # Livewire pages: facilities, categories, bookings, maintenance, settings, auth
└── js/welcome.js     # Three.js campus scene on the landing page
database/migrations/  # Schema
tests/                # Pest feature and unit tests
```

---

## 💻 Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 (PHP 8.3+) |
| UI | Livewire 4, Flux UI 2, Tailwind CSS 4 |
| 3D illustration | Three.js |
| Auth | Laravel Fortify (2FA, passkeys, email verification) |
| Database | SQLite by default, any Laravel-supported database |
| Build | Vite |
| Testing and quality | Pest, Larastan (PHPStan), Laravel Pint |
| CI | GitHub Actions: lint, static analysis and tests on every push and pull request |

---

## 🗄️ Database Schema

| Table | Key columns | Purpose |
|---|---|---|
| `users` | name, email, password, role, 2FA columns | Accounts and roles |
| `categories` | name (unique), description | Groups of facilities, e.g. labs or halls |
| `facilities` | category_id, name, location, capacity, is_active | Bookable spaces |
| `bookings` | user_id, facility_id, start_time, end_time, purpose, status, reviewed_by | Booking requests and decisions |
| `maintenance_requests` | facility_id, reported_by, title, description, priority, status, resolved_at | Problem reports |

**Relationships:** a category has many facilities; a facility has many bookings and maintenance requests; a user has many bookings and reports. Bookings are indexed on `(facility_id, start_time, end_time)` to keep overlap checks fast.

---

## ⚡ Getting Started

### Prerequisites

- PHP 8.3 or newer and Composer
- Node.js 22 and npm

### 1. Clone and set up

```bash
git clone https://github.com/dambeepbeep/campus-booking.git
cd campus-booking
composer setup
```

`composer setup` installs PHP and npm packages, creates `.env`, generates the app key, runs the migrations on a local SQLite file, and builds the frontend.

### 2. Run the app

```bash
composer dev
```

Open **http://localhost:8000** and register an account.

### 3. Verify your email and make yourself an admin

Mail is written to the log by default (`MAIL_MAILER=log`), so the verification link appears in `storage/logs/laravel.log`. To skip that and give your account the admin role:

```bash
php artisan tinker
```

```php
$u = App\Models\User::where('email', 'you@example.com')->first();
$u->forceFill(['role' => 'admin', 'email_verified_at' => now()])->save();
```

Use `'staff'` instead of `'admin'` for a reviewer account. The seeder is empty on purpose, so add your own categories and facilities from the Facilities page.

---

## 🧪 Testing and Code Quality

```bash
composer test        # Pint lint check, PHPStan, then the Pest test suite
composer lint        # Fix code style with Pint
```

Tests cover booking creation and overlap rules, booking review (including stale decisions), facility and category management, maintenance actions, role policies, authentication, and settings.

---

## 🤝 Team

Built as a team project.

| GitHub | Contribution |
|---|---|
| [@dambeepbeep](https://github.com/dambeepbeep) | Base application and overall UI |
| [@izzullun](https://github.com/izzullun) | Contributor |
| [@Ahmdnashrullah](https://github.com/Ahmdnashrullah) | Contributor |
| [@aniqqnafan](https://github.com/aniqqnafan) | Contributor |

---

## 📄 License

Released under the [MIT License](LICENSE).
