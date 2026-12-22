# InfinityFree deployment checklist

1. Upload all project files to public_html/criclearn.
2. Create a MySQL database in InfinityFree hPanel.
3. Import database/criclearn.sql into the database.
4. Set these environment variables in the hosting panel if supported, or edit config/db.php and config/mail.php directly:
   - DB_HOST
   - DB_NAME
   - DB_USER
   - DB_PASS
   - DB_PORT
   - SMTP_HOST
   - SMTP_PORT
   - SMTP_USER
   - SMTP_PASS
   - SMTP_SECURE
   - MAIL_FROM
   - MAIL_FROM_NAME
5. Open https://yourdomain.com/criclearn.
