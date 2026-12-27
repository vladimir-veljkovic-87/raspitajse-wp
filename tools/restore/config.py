"""Build only a disposable bootstrap from the existing local fixture harness."""
from pathlib import Path
import secrets,os
assert __debug__ and os.getcwd()=='/fresh' and Path('/tmp/rs2715-disposable').is_file()
base=Path('/tmp/local.php')
with base.open('a') as out:
    for name in ['AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT']:
        out.write("define('%s','%s');\n"%(name,secrets.token_hex(32)))
src=Path('tools/mobile/site.php').read_text()
head=src.split("if (PHP_SAPI==='cli' && !isset")[0].split("fixture_filter('pre_wp_mail'")[0]
head=head.replace("['cmb2/init.php',","['raspitajse-communications/raspitajse-communications.php','cmb2/init.php',")
init=src[src.index("fixture_filter('superio_get_jobs_layout_sidebar'"):src.index("add_filter('wp_private_message_get_option")]
seed=src[src.index("    update_option('timezone_string'"):src.index("    $pages=")]
assert 'wp_insert_user' in seed and 'wp-settings.php' in init
code=head+"require '/fresh/tools/restore/guard.php';\n"+init
code+="require_once ABSPATH.'wp-content/plugins/raspitajse-commerce/includes/class-raspitajse-free-job-access-policy.php';\n"
code+="require '/fresh/tools/restore/orders.php';\n"
if os.environ['PHASE']=='capture':
    code+=seed+"require '/fresh/tools/restore/seed.php';\n"
else:
    code+="require '/fresh/tools/restore/verify.php';\n"
Path('/tmp/dry/site.php').write_text(code)
