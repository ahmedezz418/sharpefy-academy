<script setup>
import CertificateWorkspace from '../Components/Certificates/CertificateWorkspace.vue';
defineProps({certificates:Object,canIssue:Boolean,programs:Array,selection:Object});
</script>
<template><CertificateWorkspace :certificates="certificates" :can-issue="canIssue" :programs="programs" :selection="selection"/></template>
