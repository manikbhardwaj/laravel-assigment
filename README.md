# Event Booking System (Backend)

Laravel 12 API for event booking with role-based access control, mocked payments, queued notifications, and caching.

## Requirements
- PHP 8.3+
- Composer
- MySQL 8+

## Setup
1. Copy the environment file:
   - `copy .env.example .env`
2. Update `.env` with your MySQL credentials:
   - `DB_DATABASE=event_booking`
   - `DB_USERNAME=...`
   - `DB_PASSWORD=...`
3. Install dependencies:
   - `composer install`
4. Generate app key:
   - `php artisan key:generate`
5. Run migrations and seeders:
   - `php artisan migrate --seed`

Seeded data includes: 2 admins, 3 organizers, 10 customers, 5 events, 15 tickets, 20 bookings.

## Queue & Notifications
Booking confirmation notifications are queued. Default `.env.example` uses:
- `QUEUE_CONNECTION=database`

Run the queue worker in another terminal:
- `php artisan queue:work`

Mail is logged by default (`MAIL_MAILER=log`). Update mail settings in `.env` if needed.

## Caching
The default events list (page 1, 10 per page, no filters) is cached for 2 minutes and cleared on event/ticket changes.

## Authentication
Sanctum is used for API token authentication.

## API Endpoints
Base prefix: `/api`

Auth:
- `POST /api/register`
- `POST /api/login`
- `POST /api/logout`
- `GET /api/me`

Events:
- `GET /api/events` (pagination, search, filter by date/location)
- `GET /api/events/{id}` (with tickets)
- `POST /api/events` (organizer/admin)
- `PUT /api/events/{id}` (organizer/admin)
- `DELETE /api/events/{id}` (organizer/admin)

Tickets:
- `POST /api/events/{event_id}/tickets` (organizer/admin)
- `PUT /api/tickets/{id}` (organizer/admin)
- `DELETE /api/tickets/{id}` (organizer/admin)

Bookings:
- `POST /api/tickets/{id}/bookings` (customer)
- `GET /api/bookings` (customer)
- `PUT /api/bookings/{id}/cancel` (customer)

Payments:
- `POST /api/bookings/{id}/payment` (customer)
- `GET /api/payments/{id}` (customer/admin)

## Testing
Run all tests:
- `php artisan test`

Included:
- Feature tests: registration, login, event creation, ticket booking, payment
- Unit test: PaymentService

## Postman Collection
See `postman/EventBooking.postman_collection.json`.
