<?php
declare(strict_types=1);
// Gmail-only SMTP transport: verified TLS, no external dependencies.
function smtp_address(string $address): bool {
 return strlen($address)<=200 && (bool)filter_var($address,FILTER_VALIDATE_EMAIL) && !preg_match('/[\r\n<>\s]/',$address) && !preg_match('/\.(test|invalid|example|localhost)$/i',$address) && !preg_match('/@(example\.(com|net|org)|localhost)$/i',$address);
}
function smtp_write($socket,string $data): void {
 while($data!=='') { $n=@fwrite($socket,$data); if(!$n) throw new RuntimeException('SMTP: không ghi được dữ liệu.'); $data=substr($data,$n); }
}
function smtp_expect($socket,array $codes,string $stage): void {
 $deadline=microtime(true)+7; $lines=0;
 do {
  if(++$lines>100 || microtime(true)>$deadline) throw new RuntimeException('SMTP: quá thời gian phản hồi ('.$stage.').');
  $line=fgets($socket,2048);
  if($line===false || !preg_match('/^(\d{3})([ -])/',$line,$m)) throw new RuntimeException('SMTP: mất kết nối ('.$stage.').');
  $code=(int)$m[1];
 } while($m[2]==='-');
 if(!in_array($code,$codes,true)) throw new RuntimeException('SMTP '.$code.' ('.$stage.').');
}
function smtp_command($socket,string $command,array $codes,string $stage): void { smtp_write($socket,$command."\r\n");smtp_expect($socket,$codes,$stage); }
function smtp_message(string $from,string $to,string $subject,string $body): string {
 // Fold encoded UTF-8 subject into RFC 2047 encoded words without splitting characters.
 $words=[];$chunk='';foreach(preg_split('//u',$subject,-1,PREG_SPLIT_NO_EMPTY)?:[] as $char){if(strlen($chunk.$char)>42){$words[]='=?UTF-8?B?'.base64_encode($chunk).'?=';$chunk='';}$chunk.=$char;}if($chunk!=='')$words[]='=?UTF-8?B?'.base64_encode($chunk).'?=';
 return 'Date: '.date(DATE_RFC2822)."\r\nFrom: EduFlow <{$from}>\r\nTo: <{$to}>\r\nSubject: ".implode("\r\n ",$words)."\r\nMessage-ID: <".bin2hex(random_bytes(16))."@".substr(strrchr($from,'@'),1).">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($body),76,"\r\n");
}
function smtp_deliver($socket,array $cfg,string $to,string $subject,string $body): void {
 smtp_expect($socket,[220],'chào máy chủ');
 smtp_command($socket,'EHLO localhost',[250],'EHLO');
 if((int)$cfg['port']===587){smtp_command($socket,'STARTTLS',[220],'STARTTLS');if(!@stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new RuntimeException('SMTP: không xác thực được TLS.');smtp_command($socket,'EHLO localhost',[250],'EHLO TLS');}
 smtp_command($socket,'AUTH LOGIN',[334],'AUTH');smtp_command($socket,base64_encode($cfg['email']),[334],'tài khoản');smtp_command($socket,base64_encode($cfg['password']),[235],'mật khẩu ứng dụng');
 smtp_command($socket,'MAIL FROM:<'.$cfg['email'].'>',[250],'MAIL FROM');smtp_command($socket,'RCPT TO:<'.$to.'>',[250,251],'người nhận');smtp_command($socket,'DATA',[354],'DATA');
 smtp_write($socket,smtp_message($cfg['email'],$to,$subject,$body).".\r\n");smtp_expect($socket,[250],'chấp nhận thư');
 // Acceptance already confirmed; a QUIT failure must not trigger a duplicate.
 @fwrite($socket,"QUIT\r\n");
}
function smtp_send(array $cfg,string $to,string $subject,string $body): void {
 if(!smtp_address($cfg['email'])||!smtp_address($to))throw new RuntimeException('Địa chỉ email không hợp lệ hoặc chỉ dùng nội bộ.');
 if(!extension_loaded('openssl'))throw new RuntimeException('PHP chưa bật OpenSSL.');
 if(!in_array((int)$cfg['port'],[465,587],true))throw new RuntimeException('Cổng SMTP không hợp lệ.');
 $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>'smtp.gmail.com','allow_self_signed'=>false,'SNI_enabled'=>true]]);
 $socket=@stream_socket_client(((int)$cfg['port']===465?'tls://':'tcp://').'smtp.gmail.com:'.$cfg['port'],$errno,$err,6,STREAM_CLIENT_CONNECT,$ctx);
 if(!$socket)throw new RuntimeException('Không kết nối được Gmail SMTP. Kiểm tra Internet, cổng và chứng chỉ CA của PHP.');
 stream_set_timeout($socket,6);
 try{smtp_deliver($socket,$cfg,$to,$subject,$body);}finally{fclose($socket);}
}
