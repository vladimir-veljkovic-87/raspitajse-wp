set -eu
cd /usr/local/apache2
htpasswd -iBc /lab/users preview </lab/password
chmod 644 /lab/users
sed -i 's/^Listen 80$/Listen 127.0.0.1:8080/;s/^#LoadModule rewrite_module/LoadModule rewrite_module/;s/^#LoadModule ssl_module/LoadModule ssl_module/;s/^#LoadModule socache_shmcb_module/LoadModule socache_shmcb_module/;s/^#LoadModule cgid_module/LoadModule cgid_module/' conf/httpd.conf
httpd -M 2>/dev/null | grep -q 'cgid_module' || echo 'LoadModule cgid_module modules/mod_cgid.so' >>conf/httpd.conf
cat >>conf/httpd.conf <<'CONF'
ServerName localhost
Listen 127.0.0.1:8443
<Directory "/lab/parent">
  AllowOverride All
  Require all granted
  Options FollowSymLinks
</Directory>
<Directory "/lab/parent/public_html_stage">
  Options FollowSymLinks ExecCGI
  AddHandler cgi-script .php
  DirectoryIndex index.php
</Directory>
<VirtualHost 127.0.0.1:8080>
  ServerName stage.raspitajse.com
  DocumentRoot /lab/parent/public_html_stage
</VirtualHost>
<VirtualHost 127.0.0.1:8443>
  ServerName stage.raspitajse.com
  ServerAlias other.invalid
  DocumentRoot /lab/parent/public_html_stage
  SSLEngine on
  SSLCertificateFile /lab/cert
  SSLCertificateKeyFile /lab/key
</VirtualHost>
<VirtualHost 127.0.0.1:8443>
  ServerName parent.invalid
  DocumentRoot /lab/parent
  SSLEngine on
  SSLCertificateFile /lab/cert
  SSLCertificateKeyFile /lab/key
</VirtualHost>
<VirtualHost 127.0.0.1:8443>
  ServerName early.invalid
  DocumentRoot /lab/parent
  SSLEngine on
  SSLCertificateFile /lab/cert
  SSLCertificateKeyFile /lab/key
  RewriteEngine On
  RewriteCond /lab/parent%{REQUEST_URI} !-f
  RewriteCond /lab/parent%{REQUEST_URI} !-d
  RewriteRule ^/public_html_stage/ /index.php [L]
</VirtualHost>
# Counterfactual only. Never applied to a real parent.
<VirtualHost 127.0.0.1:8443>
  ServerName guarded.invalid
  DocumentRoot /lab/parent
  SSLEngine on
  SSLCertificateFile /lab/cert
  SSLCertificateKeyFile /lab/key
  RewriteEngine On
  RewriteRule ^/+public_html_stage(?:/|$) - [F,L,NC]
  RewriteCond /lab/parent%{REQUEST_URI} !-f
  RewriteCond /lab/parent%{REQUEST_URI} !-d
  RewriteRule ^/public_html_stage/ /index.php [L]
</VirtualHost>
CONF
httpd -t
exec httpd-foreground
