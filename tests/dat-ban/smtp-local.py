import base64, email, os, socket, socketserver, ssl, subprocess, sys, tempfile, threading
from pathlib import Path
php, checkout, openssl = sys.argv[1:]
class Smtp(socketserver.StreamRequestHandler):
    def send(self,s):
        self.wfile.write((s+'\r\n').encode())
    def handle(self):
        self.server.connections += 1
        self.send('220 localhost test')
        reading=False
        lines=[]
        while line:=self.rfile.readline():
            if reading:
                if line==b'.\r\n':
                    self.server.messages.append(b''.join(lines))
                    self.send('250 accepted')
                    reading=False
                else: lines.append(line)
                continue
            cmd=line.upper()
            if cmd.startswith(b'EHLO'):
                self.send('250-localhost')
                self.send('250 AUTH PLAIN')
            elif cmd.startswith(b'AUTH PLAIN '): self.send('235 authenticated')
            elif cmd.startswith(b'AUTH PLAIN'): self.send('334 ')
            elif line.strip()==base64.b64encode(b'\x00test-user\x00test-only-secret'): self.send('235 authenticated')
            elif cmd.startswith(b'MAIL FROM'): self.send('250 sender accepted')
            elif cmd.startswith(b'RCPT TO'):
                self.send('550 denied' if self.server.reject else '250 recipient accepted')
            elif cmd.startswith(b'DATA'):
                lines=[]
                reading=True
                self.send('354 enter message')
            elif cmd.startswith(b'QUIT'):
                self.send('221 bye')
                return
            else: self.send('500 unknown')
class Server(socketserver.ThreadingTCPServer):
    daemon_threads=True
    def get_request(self):
        c,a=super().get_request()
        return self.ctx.wrap_socket(c,server_side=True),a
with tempfile.TemporaryDirectory(prefix='fbn-smtp-test-') as d:
    cert,key,runner=(str(Path(d)/n) for n in ('test.crt','test.key','dispatch.php'))
    subprocess.run([openssl,'req','-x509','-newkey','rsa:2048','-nodes','-keyout',key,'-out',cert,'-days','1','-subj','/CN=localhost','-addext','subjectAltName=DNS:localhost'],check=True,capture_output=True)
    Path(runner).write_text("""<?php
require $argv[1].'/modules/dat-ban/BookingNotification.php';
echo Fbn\\Reservations\\BookingNotification::dispatch($argv[2],$argv[3],'DBQA-TEST','Thảo Điền','2030-11-10 13:00:00')?'accepted':'not accepted';
""",encoding='utf-8')
    ctx=ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
    ctx.load_cert_chain(cert,key)
    with Server(('127.0.0.1',0),Smtp) as s:
        s.ctx=ctx
        s.messages=[]
        s.connections=0
        s.reject=False
        thread=threading.Thread(target=s.serve_forever,daemon=True)
        thread.start()
        addr='qa@example.invalid'
        env=dict(os.environ,RESTAURANT_BOOKING_MAIL_MODE='smtp',RESTAURANT_BOOKING_MAIL_FROM='sender@example.invalid',RESTAURANT_BOOKING_SMTP_USER='test-user',RESTAURANT_BOOKING_SMTP_PASSWORD='test-only-secret',RESTAURANT_BOOKING_SMTP_PORT=str(s.server_address[1]),RESTAURANT_BOOKING_SMTP_HOST='localhost',RESTAURANT_BOOKING_MAIL_TEST_RECIPIENT=addr,NO_PROXY='localhost,127.0.0.1')
        def send(status,to=addr,ca=cert):
            h=subprocess.run([php,'-d','curl.cainfo='+ca,runner,checkout,to,status],env=env,text=True,capture_output=True,check=True)
            return h.stdout
        for status in ('DA_XAC_NHAN','DA_HUY'):
            assert send(status)=='accepted',status
            msg=email.message_from_bytes(s.messages[-1])
            assert msg['To']=='<'+addr+'>' and 'DBQA-TEST' in msg.get_payload(decode=True).decode('utf-8')
            assert 'Thảo Điền' in msg.get_payload(decode=True).decode('utf-8')
            print('PASS TLS SMTP',status)
        before=s.connections
        assert send('CHO_XAC_NHAN')=='not accepted'
        assert send('DA_HUY','other@example.invalid')=='not accepted'
        assert s.connections==before
        print('PASS pending status and non-demo recipient never connect')
        s.reject=True
        assert send('DA_HUY')=='not accepted' and len(s.messages)==2
        print('PASS SMTP refusal is reported as failure')
        s.shutdown()
