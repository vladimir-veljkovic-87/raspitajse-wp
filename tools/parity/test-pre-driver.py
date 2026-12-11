"""Fresh PHP processes with fake driver only; no WP bootstrap or database."""
import json
from pathlib import Path
import subprocess
import unittest

CHILD = Path(__file__).with_name('pre-driver-test-child.php')

class DriverBoundaryTests(unittest.TestCase):
    def run_case(self, case, sql=None):
        result = subprocess.run(['php', '-n', str(CHILD), case], input=json.dumps(sql),
                                capture_output=True, text=True)
        self.assertEqual(result.returncode, 0, 'CHILD_FAILED_WITH_OUTPUT_SUPPRESSED')
        self.assertEqual(result.stderr, '', 'CHILD_STDERR_SUPPRESSED')
        self.assertEqual(len(result.stdout.splitlines()), 1)
        self.assertTrue(result.stdout.startswith('PASS: '), 'UNSAFE_CHILD_OUTPUT_SUPPRESSED')
        for forbidden in ['PRIVATE_SENTINEL', 'secret=', 'SYNTHETIC', 'Stack trace', '/repo/', '/fresh/']:
            self.assertNotIn(forbidden, result.stdout)
        if 'REJECTION_AND_SHUTDOWN_LATCH ' in result.stdout:
            data = json.loads(result.stdout.split('REJECTION_AND_SHUTDOWN_LATCH ', 1)[1])
            self.assertEqual(set(data), {'operation_class','table_class','component_id','component_sha256','relative_source','line'})
        return result.stdout

    def test_reviewed_read(self): self.run_case('read')
    def test_source_tamper(self): self.run_case('tamper')
    def test_direct_and_connection_paths(self):
        for case in ['mode','names','charset','select','ping','connect','constructor','real-connect',
                     'real-connect-suppressed','next-result','unknown-frame','shutdown']:
            with self.subTest(case=case): self.run_case(case)
    def test_finite_read_grammar_rejects_every_other_form(self):
        cases = [
            'UPDATE PRIVATE_SENTINEL SET secret=123', 'INSERT INTO PRIVATE_SENTINEL VALUES(1)',
            'DELETE FROM PRIVATE_SENTINEL', 'CREATE TABLE PRIVATE_SENTINEL(x INT)',
            'DROP TABLE PRIVATE_SENTINEL', 'REPLACE INTO PRIVATE_SENTINEL VALUES(1)',
            'ALTER TABLE PRIVATE_SENTINEL ADD x INT', 'TRUNCATE PRIVATE_SENTINEL',
            'SELECT 1', 'SHOW TABLES', 'DESCRIBE PRIVATE_SENTINEL',
            'SELECT @@SESSION.sql_mode;', 'SELECT @@SESSION.sql_mode; DELETE FROM PRIVATE_SENTINEL',
            'SELECT @@SESSION.sql_mode -- PRIVATE_SENTINEL', '/* PRIVATE_SENTINEL */ SELECT @@SESSION.sql_mode',
            '/*!50000 SELECT @@SESSION.sql_mode */', 'SELECT/**/@@SESSION.sql_mode',
            'SELECT @@SESSION.sql_mode # PRIVATE_SENTINEL',
            'WITH x AS (SELECT 1) SELECT * FROM x', 'SELECT "PRIVATE_SENTINEL"',
            "SELECT 'a\\\'PRIVATE_SENTINEL'", 'SELECT `PRIVATE_SENTINEL`',
            'SELECT 0x4142', "SELECT b'0101'", 'SELECT LOAD_FILE("PRIVATE_SENTINEL")',
            'SELECT SLEEP(1)', 'SELECT GET_LOCK("PRIVATE_SENTINEL",1)',
            'SELECT @@SESSION.sql_mode INTO OUTFILE "PRIVATE_SENTINEL"',
            'SELECT @@SESSION.sql_mode FOR UPDATE', 'SELECT @x:=1',
            'SELECT unknown_function()', 'SELECT @@SESSION.sql_mode UNION SELECT 1',
            'SELECT @@SESSION.sql_mode\x00', 'SELＥCT @@SESSION.sql_mode', '', None, {}, 123,
        ]
        for index, sql in enumerate(cases):
            with self.subTest(case=index): self.run_case('sql', sql)

if __name__ == '__main__': unittest.main()
