# Ezz Property Listings

Real estate projects for WordPress, with a listing that visitors can filter by area and status.

![Ezz Property Listings](screenshots/listing.png)

## Features

- A Projects section in the dashboard, with areas and statuses
- Fields for starting price, unit types, unit sizes, and delivery
- A listing with filters and page numbers that works without JavaScript
- Filtered results have their own address, so they can be shared
- Project details added to each project page
- Works in left-to-right and right-to-left pages, with an Arabic translation

## How to use

1. Install and activate the plugin.
2. Add your areas and projects under **Projects**.
3. Put `[ezz_projects]` in any page.

| Attribute | Default | What it does |
|---|---|---|
| `per_page` | `9` | Projects on each page, up to 50 |
| `columns` | `3` | Most columns, from 1 to 4 |
| `area` | | Only these areas (slugs, separated by commas) |
| `status` | | Only these statuses (slugs, separated by commas) |
| `filter` | `yes` | `no` hides the filter |

Example: `[ezz_projects status="ready-to-move" columns="2" filter="no"]`

The currency is set under **Projects > Settings**. Deleting the plugin removes its settings and keeps the projects.

## Requirements

WordPress 6.4 or later and PHP 7.4 or later.

## License

[GPL-2.0-or-later](LICENSE)

Made by [Abdelrahman Ezz](https://abdelrahman-ezz.com/).
