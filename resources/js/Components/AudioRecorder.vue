<script setup>
import { ref, onBeforeUnmount } from 'vue';
import { useI18n } from 'vue-i18n';
const props=defineProps({seconds:Number}); const emit=defineEmits(['recorded']); const {t}=useI18n();
const recording=ref(false), busy=ref(false), error=ref(''), elapsed=ref(0);
let recorder, stream, timer, chunks=[];
function release(){ clearInterval(timer); stream?.getTracks().forEach(track=>track.stop()); }
async function start(){
    error.value='';
    try {
        if(!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) throw new Error('unsupported');
        stream=await navigator.mediaDevices.getUserMedia({audio:true}); chunks=[]; elapsed.value=0;
        recorder=new MediaRecorder(stream);
        recorder.ondataavailable=e=>{if(e.data.size) chunks.push(e.data);};
        recorder.onstop=async()=>{
            release(); busy.value=true;
            let context;
            try {
                const blob=new Blob(chunks,{type:recorder.mimeType});
                context=new (window.AudioContext || window.webkitAudioContext)();
                const decoded=await context.decodeAudioData(await blob.arrayBuffer());
                if(decoded.duration>props.seconds+1) throw new Error('too long');
                const frames=Math.min(Math.floor(decoded.duration*16000),props.seconds*16000);
                const offline=new OfflineAudioContext(1,Math.max(1,frames),16000), source=offline.createBufferSource();
                source.buffer=decoded; source.connect(offline.destination); source.start();
                const rendered=await offline.startRendering(), pcm=rendered.getChannelData(0);
                const buffer=new ArrayBuffer(44+pcm.length*2), view=new DataView(buffer);
                const text=(at,s)=>{for(let i=0;i<s.length;i++)view.setUint8(at+i,s.charCodeAt(i));};
                text(0,'RIFF');view.setUint32(4,36+pcm.length*2,true);text(8,'WAVE');text(12,'fmt ');view.setUint32(16,16,true);
                view.setUint16(20,1,true);view.setUint16(22,1,true);view.setUint32(24,16000,true);view.setUint32(28,32000,true);
                view.setUint16(32,2,true);view.setUint16(34,16,true);text(36,'data');view.setUint32(40,pcm.length*2,true);
                pcm.forEach((sample,i)=>view.setInt16(44+i*2,Math.round(Math.max(-1,Math.min(1,sample))*(sample<0?32768:32767)),true));
                emit('recorded',new File([buffer],'recording.wav',{type:'audio/wav'}));
            }catch{error.value=t('learning.recorder_error');}finally{await context?.close();busy.value=false;}
        };
        recorder.start(); recording.value=true;
        timer=setInterval(()=>{elapsed.value++;if(elapsed.value>=props.seconds) stop();},1000);
    }catch{release();error.value=t('learning.recorder_error');}
}
function stop(){if(recorder?.state==='recording') recorder.stop();recording.value=false;clearInterval(timer);}
onBeforeUnmount(()=>{if(recorder)recorder.onstop=null;stop();release();});
</script>
<template><div class="my-4"><p class="mb-2">{{t('learning.audio_hint',{seconds})}}</p>
    <v-btn v-if="!recording" :loading="busy" @click="start">{{t('learning.record')}}</v-btn><v-btn v-else @click="stop">{{t('learning.stop')}} ({{elapsed}})</v-btn>
    <p v-if="error" role="alert">{{error}}</p>
</div></template>
