"use strict";
document.addEventListener("DOMContentLoaded", function () {
 document.querySelectorAll('[data-selection-form]').forEach(function(form){
  const all=form.querySelector('[data-select-all]');const rows=Array.from(form.querySelectorAll('[data-select-row]'));
  if(all)all.addEventListener('change',()=>rows.forEach(x=>x.checked=all.checked));
  rows.forEach(x=>x.addEventListener('change',()=>{if(all){all.checked=rows.length>0&&rows.every(x=>x.checked);all.indeterminate=rows.some(x=>x.checked)&&!all.checked;}}));
  form.addEventListener('submit',function(e){if(e.submitter&&e.submitter.matches('[data-print-one], [data-confirm-return]')){rows.forEach(x=>x.checked=false);return;}if(!rows.some(x=>x.checked)){e.preventDefault();alert('Chọn ít nhất một đơn.');}});
 });
 const form=document.querySelector('[data-scan-form]');if(!form)return;
 const input=form.querySelector('[data-scan-code]'),video=form.querySelector('[data-camera-video]'),msg=form.querySelector('[data-camera-message]'),start=form.querySelector('[data-camera-start]'),stopButton=form.querySelector('[data-camera-stop]');let stream=null,running=false,busy=false;
 function stop(){running=false;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;video.srcObject=null;video.hidden=true;stopButton.hidden=true;start.disabled=false;}
 stopButton.addEventListener('click',stop);window.addEventListener('pagehide',stop);
 start.addEventListener('click',async function(){
  if(!window.isSecureContext||!navigator.mediaDevices){msg.textContent='Camera cần HTTPS hoặc localhost. Dùng link HTTPS ngrok trên điện thoại.';return;}
  if(!('BarcodeDetector' in window)){msg.textContent='Trình duyệt chưa hỗ trợ bộ đọc mã vạch. Dùng máy quét USB/Bluetooth hoặc nhập mã trên phiếu.';return;}
  try{const formats=await BarcodeDetector.getSupportedFormats();if(!formats.includes('code_128'))throw new Error('Thiết bị chưa hỗ trợ Code128.');const detector=new BarcodeDetector({formats:['code_128']});stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'}});video.srcObject=stream;video.hidden=false;await video.play();running=true;start.disabled=true;stopButton.hidden=false;msg.textContent='Đưa mã vạch vào camera. Quét hợp lệ sẽ ghi nhận đã nhận hàng.';
   async function scan(){if(!running)return;try{if(!busy){busy=true;const codes=await detector.detect(video);busy=false;const hit=codes.find(x=>/^FL-[A-F0-9]{16}$/.test(x.rawValue));if(hit){input.value=hit.rawValue;stop();form.requestSubmit();return;}}}catch(e){busy=false;msg.textContent='Chưa đọc được mã. Giữ phiếu rõ nét trước camera.';}if(running)setTimeout(scan,250);}scan();
  }catch(e){stop();msg.textContent='Không mở/đọc được camera. '+e.message+' Bạn có thể dùng máy quét hoặc nhập mã.';}
 });
});
