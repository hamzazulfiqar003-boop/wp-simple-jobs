# WP Simple Jobs

A lightweight WordPress plugin to manage job listings and applications directly from your site. Admins can view, review, and manage applications with CV uploads.

---

## **Plugin Features**

- Add and manage job listings via a custom post type (`job`).  
- Applicants can submit applications with name, email, phone, message, and CV upload.  
- Admin can view applications in WordPress admin with:  
  - Download CV  
  - Mark as reviewed  
  - Delete single or multiple applications  
- Bulk actions for managing applications.  
- Shortcode to display jobs on the front-end.

---

## **Installation**

1. Upload the `wp-simple-jobs` folder to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Configure plugin settings:
   - Go to **Settings → Simple Jobs**.
   - Set notification email, allowed CV types, max CV size, and jobs per page.

---

## **Shortcode Usage**

Use the following shortcode to display job listings on a page:

```[wp_simple_jobs]```
