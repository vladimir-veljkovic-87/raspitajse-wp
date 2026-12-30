import subprocess, sys, time, urllib.request, urllib.error

base = "http://127.0.0.1:8080/?page_id=" + str(int(sys.argv[1]))
def get(url, expected):
    try:
        response = urllib.request.urlopen(url, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    assert response.status == expected, response.status
    print("PASS", expected)
    return response.read()

if sys.argv[2] == "off":
    result = get(base, 200)
    assert b"?post_type=job_listing" in result and b"[rs_jobs]" not in result and b"data-job" not in result
    sys.exit()
assert get(base, 200).count(b"data-job=") == 10
for q in ["strana=0","grad=unknown","naslov[]=x"]:
    get(base + "&" + q, 400)
get(base + "&strana=999", 404)
# Simulate missing catalog in this process alone.
import os
assert os.path.isfile("/tmp/trial764")
code = """$_SERVER['HTTP_HOST']='127.0.0.1:8080';
$_SERVER['REQUEST_URI']='/?page_id=%d';
$_GET['page_id']='%d';
require '/data/www/wp-load.php';
wp();
unregister_taxonomy('job_listing_location');
register_shutdown_function(function(){echo 'RESULT'.http_response_code();});
do_action('template_redirect');""" % (int(sys.argv[1]),int(sys.argv[1]))
out = subprocess.check_output(["php","-d","sendmail_path=/bin/false","-r",code])
assert b"RESULT503" in out and b"data-job=" not in out
print("PASS missing source 503")
