# Support Ticket API

![Tests](https://github.com/hajaj-Murad-M-2001/support-tickets/actions/workflows/tests.yml/badge.svg)

REST API built with Laravel for managing customer support tickets with roles, a status workflow and notifications.

## Features
- Token authentication (Laravel Sanctum)
- Roles: customer, agent, admin
- Tickets with priority, comments and assignment
- Status workflow: open, in_progress, resolved, closed (invalid transitions rejected)
- Database notifications on status change and assignment
- Authorization with Policies
- Feature tests with Pest

## Design decisions
- **Role is not mass-assignable.** Public registration always creates a `customer`, preventing privilege escalation.
- **Status workflow** is encoded in the `TicketStatus` enum (`allowedTransitions()`), so the rules live in one place.
- **Policies** control access: customers see only their tickets, staff see all and change status, only admins assign.
- **Assignment** accepts only agents or admins.

## Tech Stack
Laravel 13, PHP 8.4+, MySQL, Sanctum, Pest

## Installation
```bash
git clone https://github.com/hajaj-Murad-M-2001/support-tickets.git
cd support-tickets
composer install
cp .env.example .env
php artisan key:generate
# configure MySQL in .env
php artisan migrate
php artisan serve
```

## API Endpoints
| Method | Endpoint | Description |
|---|---|---|
| POST | /api/register | Register (always a customer) |
| POST | /api/login | Login |
| POST | /api/logout | Logout |
| GET | /api/tickets | List (`?status=`, `?priority=`) |
| POST | /api/tickets | Create |
| GET | /api/tickets/{id} | Show with comments |
| PATCH | /api/tickets/{id}/status | Change status (staff) |
| PATCH | /api/tickets/{id}/assign | Assign (admin) |
| POST | /api/tickets/{id}/comments | Add comment |
| GET | /api/notifications | My notifications |
| PATCH | /api/notifications/{id}/read | Mark as read |

All requests need `Accept: application/json`; protected routes need `Authorization: Bearer <token>`.

## Testing
```bash
php artisan test
```