import urllib.request as u, re, sys, subprocess as s, os
assert os.path.isfile('/tmp/trial764')
base='http://127.0.0.1:8080/'
def read(q=''):
    return u.urlopen(base+q).read().decode()
html=read()
mode=sys.argv[1]
if mode=='off':
    assert 'apus-page-loading' in html and 'rs-home-css' not in html and '>Poslovi</a>' in html
elif mode=='archive':
    assert 'Otvori arhivu poslova' in html and 'role="search"' not in html
else:
    print('external assets',re.findall(r'<(?:script|link|img)[^>]+(?:src|href)="https?://(?!127)([^/"]+)',html))
    assert html.count('data-job=')==6 and 'rs-home-css' in html and 'apus-page-loading' not in html
    for variant in ['empty','unavailable']:
        change = "add_filter('query',static function($q){return str_contains($q,'SELECT ID,post_date,post_title FROM')?'SELECT 1 WHERE 0':$q;});" if variant=='empty' else "unregister_taxonomy('job_listing_location');"
        code = """$_SERVER['HTTP_HOST']='127.0.0.1:8080';$_SERVER['REQUEST_URI']='/';
        require '/data/www/wp-load.php';wp();"""+change+"""
        register_shutdown_function(function(){echo 'RESULT'.http_response_code();});
        do_action('template_redirect');"""
        out=s.check_output(['php','-d','sendmail_path=/bin/false','-r',code]).decode()
        assert 'data-job=' not in out and (('Nema oglasa' in out and 'RESULT200' in out) if variant=='empty' else ('Otvori arhivu' in out and 'RESULT503' in out))
        print('PASS',variant)
print('PASS',mode)
