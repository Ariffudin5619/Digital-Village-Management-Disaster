Overview
--------
This repo will host the Digital Village Management Dashboard (DVMD).

Tech stack
- Backend: PHP (compat with existing codebase)
- Database: MySQL / MariaDB
- Frontend: Bootstrap 5 + vanilla JS (progressive enhancement)
- Optional: PWA manifest + service worker for mobile

Core modules
- Authentication & RBAC
- Dashboard (real-time indicators)
- Complaints & Incident Reporting
- Emergency Alerts & Response Tracking
- Welfare case management
- Messaging & Notifications
- Reporting & Export

Deployment notes
- Use Apache/Nginx + PHP-FPM
- Configure env-specific DB credentials in `db_connect.php`
