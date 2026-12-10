# System Designs

Adds a **System Designs** item to the top of the admin sidebar, listing the designs a site's planner has saved in its `system_designs` table.

This service only lists. It does not create the table, the planner, the emails or the PDF reports: those stay in the site. Without the table the page shows a notice and nothing else.

## What it does

Newest first: reference, name, contact (email link and phone), vehicle, watts, estimate, a link to the PDF report and when it was submitted. The list searches, sorts and pages like the other admin lists. It does not edit or delete.

## What the site must have

A `system_designs` table (with its table prefix) holding `id`, `token`, `name`, `email`, `phone`, `notes`, `quote` (JSON with `watts` and `vehicle`), `total` and `created_at`, and a report at `/api/system-builder/report/<token>/`.

## Install

Install it from the Store (or `install-service.php osmium-system-designs`). Needs Core 1.0.0 or later and no other services. Uninstalling removes the menu item and leaves the table as it is.

## Tests

`php vendor/phpunit.phar app/services/osmium-system-designs/tests` inside the site's container.
