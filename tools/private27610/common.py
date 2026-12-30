import subprocess
php=['php','-d','sendmail_path=/bin/false','-d','memory_limit=512M','-d','allow_url_fopen=0',
     '-d','disable_functions=mail,fsockopen,pfsockopen,stream_socket_client,curl_exec,curl_multi_exec,socket_connect,exec,system,passthru,shell_exec,proc_open,popen']
def sql(q):
    return subprocess.check_output(['mariadb','--socket=/sql/mysql.sock','-N'],input=q.encode()).decode().strip()
