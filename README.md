# Support Tickets for Invision Community

Support Tickets adds a help desk to Invision Community. Members submit and follow support tickets from the front end, and staff manage them from the Admin Control Panel with departments, priorities, severities, assignments, internal notes, and email notifications. Tickets can optionally be linked to Commerce purchases, and inbound email can create tickets through SendGrid Inbound Parse.

## Features

- **Front-end ticket center**: members open new tickets, view their ticket history, reply, and mark tickets solved, closed, or re-opened. A "Support Tickets" navigation item is included.
- **ACP ticket management**: reply, assign tickets to a staff member, transfer between departments, change status, add internal notes, and delete tickets.
- **Ticket statuses**: New, Open, Pending, On Hold, Solved, and Closed.
- **Ticket filters**: All, Assigned To Me, Assigned To Me & Needing Reply, New, Awaiting Support Reply, Awaiting Customer Reply, On Hold, Solved, and Closed, with a configurable default filter.
- **Departments**: per-department staff groups, a default department, an inbound email address, an automatic start reply, office hours with a timezone and an out-of-office reply, and average response time.
- **Priorities and severities**: custom values with colors, a default value, and group permissions.
- **Permissions**: ACP restrictions control who can manage settings, departments, priorities, severities, and tickets, and whether a staff member can see all tickets or only tickets in their departments.
- **Notifications and email**: members and staff are notified when a ticket is submitted, created, replied to, put on hold, solved, closed, or assigned.
- **Spam control**: limit how often a member can submit a ticket.
- **Commerce integration**: optionally let members link a ticket to their recent purchases.
- **Inbound email**: create tickets from email through a SendGrid Inbound Parse webhook, optionally routed to a specific department.

## Requirements

- Invision Community 5
- PHP 8.2 or later
- Invision Community Commerce (optional, for linking tickets to purchases)
- A SendGrid account with Inbound Parse (optional, for creating tickets by email)
- A valid license key for this application

## Installation

1. Purchase a license and download the application package (`.tar` file) from [Deschutes Design Group](https://deschutesdesigngroup.com).
2. In the Admin Control Panel, go to **System > Site Features > Applications**.
3. Click **Install**, upload the `.tar` file, and follow the prompts.

## Configuration

ACP pages are under the **Support** tab.

### Settings

- **License**: enter your **License Key** to activate this installation. **Clear Data** resets all settings and deactivates the license.
- **Mail**: choose an inbound email provider (**None** or **Sendgrid**).
- **Configuration**:
  - **Default Filter**: the default filter for the ticket table.
  - **Interval**: how often a member may submit a support ticket.
  - **Commerce**: let members associate tickets with a recent purchase.
  - **Notifications**: a group to notify when a ticket is created, in addition to department notifications.

### Departments, priorities, and severities

Create at least one department, priority, and severity, and set the permissions for who can use each one. For each department you can set the staff groups, whether it is the default, an inbound email address, start reply and auto-reply author, and office hours.

### Inbound email with SendGrid

1. Set **Mail** to **Sendgrid** in the settings.
2. In the ACP, go to **System > REST & OAuth** and create an API key with access to the Support **Sendgrid** endpoint.
3. In SendGrid, set up Inbound Parse to post to `https://example.com/api/support/sendgrid?key=APIKEY`. To send email to a specific department, use `https://example.com/api/support/sendgrid/{departmentId}/department?key=APIKEY`.

## Support

For support, licensing, and other questions, visit [https://deschutesdesigngroup.com](https://deschutesdesigngroup.com).

## License

This is source-available software, free to use. You may install and run it on your own sites and contribute improvements back through issues and pull requests. You may not copy, redistribute, resell, or use any part of it in other works without written permission from Deschutes Design Group LLC. See [LICENSE.md](LICENSE.md) for the full terms.
