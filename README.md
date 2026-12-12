# Vaishali Book Centre

## Project Overview

This repository contains the website development project for Vaishali Book Centre.

The project is divided into two parts:

- **Frontend Design:** HTML theme customization, page layouts, styling and responsive design.
- **Application Development:** Laravel-based website implementation, backend functionality, database integration and administration panel.

**Business Reference:**\
https://www.indiamart.com/vaishali-book-centre/profile.html

## Repository Structure

```text
vaishali-book-centre/
├── html/       # HTML theme and frontend designs
├── laravel/    # Laravel web application
└── README.md   # Project documentation
```

## Frontend Development – `html/`

The `html/` directory is the working directory for the frontend developer.

- Place the existing HTML theme and all its associated assets in this directory.
- Customize the theme according to the project requirements.
- Create and modify the required HTML pages.
- Maintain all CSS, JavaScript, images, fonts and other theme assets within this directory.
- Ensure the pages work correctly on desktop and mobile devices.
- Keep all page navigation and frontend interactions functional.

All frontend design changes should be made within the `html/` directory only.

There is no requirement to install Laravel or understand its implementation for frontend design work.

## Application Development – `laravel/`

The `laravel/` directory is reserved for application development.

The Laravel developer will refer to the customized HTML theme available in the `html/` directory and integrate it into the Laravel application.

This includes:

- Converting HTML pages into Laravel Blade templates.
- Creating reusable layouts and components.
- Integrating dynamic content.
- Implementing backend functionality.
- Database integration.
- Developing the administration panel.

The frontend developer is not required to make any changes within this directory.

## Development Workflow

1. The frontend developer places and customizes the existing HTML theme inside the `html/` directory.
2. The required pages and design modifications are completed according to the project requirements.
3. The Laravel developer refers to these HTML pages and integrates them into the application.
4. Both development activities can progress independently within their respective directories.
5. Any subsequent design changes should be communicated to the Laravel developer so that the corresponding application pages can be updated.

## Important Notes

- Keep all frontend files and assets inside the `html/` directory.
- Do not modify files inside the `laravel/` directory.
- Ensure that HTML pages can be viewed and tested independently without Laravel.
- Communicate changes to common elements such as headers, footers, navigation, CSS and JavaScript.
- Regularly update the repository with completed frontend changes.

The `html/` directory will remain the frontend design reference, while the `laravel/` directory will contain the actual functional website.
