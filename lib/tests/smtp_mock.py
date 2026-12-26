#!/usr/bin/env python3
"""Tiny STARTTLS mail server for tests: smtp_mock.py PORT CERT KEY OUTDIR MODE
MODE: ok | badauth | notls | reject | stall"""
import base64, json, os, socket, ssl, sys, time
port, cert, key, out, mode = int(sys.argv[1]), *sys.argv[2:6]
srv = socket.socket(); srv.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1); srv.bind(("127.0.0.1", port)); srv.listen(5)
n = 0
while True:
    c, _ = srv.accept(); rec = {"tls": False, "auth": None, "plain_auth": False}
    try:
        c.sendall(b"220 mock\r\n"); f = c.makefile("rb")
        while True:
            line = f.readline()
            if not line: break
            cmd = line.decode().strip(); up = cmd.upper()
            if up.startswith("EHLO"):
                if mode == "stall": time.sleep(30)
                c.sendall(b"250-mock\r\n" + (b"250-AUTH PLAIN\r\n250 SIZE 1\r\n" if rec["tls"] or mode == "notls" else b"250-STARTTLS\r\n250 SIZE 1\r\n"))
            elif up == "STARTTLS":
                c.sendall(b"220 go\r\n")
                x = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER); x.load_cert_chain(cert, key)
                c = x.wrap_socket(c, server_side=True); f = c.makefile("rb"); rec["tls"] = True
            elif up.startswith("AUTH PLAIN"):
                rec["auth"] = base64.b64decode(cmd.split()[2]).decode().split("\0")[1:]; rec["plain_auth"] = not rec["tls"]
                c.sendall(b"535 no\r\n" if mode == "badauth" else b"235 ok\r\n")
            elif up.startswith("MAIL FROM"): rec["from"] = cmd; c.sendall(b"250 ok\r\n")
            elif up.startswith("RCPT TO"): rec["to"] = cmd; c.sendall(b"550 no\r\n" if mode == "reject" else b"250 ok\r\n")
            elif up == "DATA":
                c.sendall(b"354 go\r\n"); d = b""
                while not d.endswith(b"\r\n.\r\n"): d += f.readline()
                rec["data"] = d[:-5].decode(); c.sendall(b"250 queued\r\n")
            elif up == "QUIT": break
    except Exception as e: rec["error"] = type(e).__name__
    n += 1; json.dump(rec, open(os.path.join(out, f"{n:03}.json"), "w")); c.close()
