#
#© A. Butchart Consulting 2025 - All rights reserved
#No part may be reproduced without permission, though personal, non-commercial use with proper credit may be allowed.
#
import json
import smtplib
from email.message import EmailMessage
from os.path import basename
import os
import sys
from email.mime.multipart import MIMEMultipart
from email.mime.text import MIMEText
from email.mime.application import MIMEApplication
from pathlib import Path

# -- send an email
# Parameters
# 1-To
# 2-cc
# 3-Subject
# 4-Message Body
# 5-Files To Attach
#print(len(sys.argv))
#print(sys.argv[0])
#print(sys.argv[1])
#print(sys.argv[2])
#print(sys.argv[3])
config_path = Path(__file__).resolve().parent.parent / ".mail.conf"

if not os.path.isfile(config_path):
	print('The configuration file is not present - quitting')
	quit()

with open(config_path, 'r') as wrkFile:
    AppConfig = json.load(wrkFile)
# the result is a Python dictionary:
mailfrom   = AppConfig["GMAIL"]["mailfrom"]
username   = AppConfig["GMAIL"]["username"]
password   = AppConfig["GMAIL"]["password"]
smtpserver = AppConfig["GMAIL"]["smtpserver"]
smtpport   = AppConfig["GMAIL"]["smtpport"]

txtPlain = sys.argv[4]
txtHTML = """\
<html>
  <head></head>
  <body>
    <pre>""" + txtPlain +  """</pre>
  </body>
</html>
"""
part1 = MIMEText(txtPlain, 'plain')
part2 = MIMEText(txtHTML, 'html')

# Create message container - the correct MIME type is multipart/alternative.
msg = MIMEMultipart('alternative')

msg.attach(part1)
msg.attach(part2)

msg['From'] = mailfrom
msg['To'] = sys.argv[1]
msg['cc'] = sys.argv[2]
msg['Subject'] = sys.argv[3]

if len(sys.argv) > 5 : 
    wrkString = sys.argv[5]
    arrFiles = wrkString.split(",")
    for f in arrFiles or []:
        print(f)
        with open(f, "rb") as fil:
            part = MIMEApplication(
                fil.read(),
                Name=basename(f)
            )
        print (basename(f))
        # After the file is closed
        part['Content-Disposition'] = 'attachment; filename="%s"' % basename(f)
        msg.attach(part)

with smtplib.SMTP_SSL(smtpserver, smtpport) as smtp:
    smtp.login(username, password) 
    smtp.send_message(msg)

