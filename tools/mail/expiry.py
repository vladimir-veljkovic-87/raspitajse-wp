"""Only used in the disposable mail harness."""
import subprocess
import time
from pathlib import Path

def execute(op, background=False):
    cmd=['php','tools/mail/alerts.php','expiry-'+op]
    if background:
        return subprocess.Popen(cmd,stdout=subprocess.DEVNULL)
    subprocess.run(cmd,stdout=subprocess.DEVNULL,check=True,timeout=40)

def wait_for(name,child):
    end=time.monotonic()+12
    while not Path('/tmp',name).exists():
        assert child.poll() is None and time.monotonic()<end
        time.sleep(.01)

def resume(name):
    Path('/tmp','go-'+name).touch()

def overlap():
    with execute('prime',True) as second:
        wait_for('primed',second)
        with execute('hold',True) as first:
            wait_for('hold',first)
            resume('primed')
            loser=second.wait(timeout=10)
            resume('hold')
            winner=first.wait(timeout=10)
            assert not loser and not winner

def renewal():
    with execute('renew-hold',True) as first:
        wait_for('renew-hold',first)
        try:
            execute('renew')
        finally:
            resume('renew-hold')
        assert first.wait(timeout=10)==0
    execute('verify')

def takeover():
    with execute('old',True) as old:
        wait_for('old',old)
        with execute('new',True) as new:
            try:
                wait_for('new',new)
                resume('old')
                assert old.wait(timeout=10)==0
                execute('owner')
            finally:
                resume('old')
                resume('new')
            assert new.wait(timeout=10)==0
    execute('released')

def race(mode):
    prefix='race-'+mode+'-'
    with execute(prefix+'start',True) as writer:
        try:
            wait_for('write-'+mode,writer)
            execute(prefix+'change')
        finally:
            resume('write-'+mode)
        assert writer.wait(timeout=12)==0
    execute(prefix+'verify')
