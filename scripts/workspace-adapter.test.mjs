import test from 'node:test';
import assert from 'node:assert/strict';
import {workspaceRequest} from '../resources/js/adapters/workspaceAdapter.js';

test('mutations send the decoded Laravel XSRF cookie and same-origin credentials', async () => {
 const originalFetch=globalThis.fetch,originalDocument=globalThis.document;
 try {
  globalThis.document={cookie:'preference=light; XSRF-TOKEN=encrypted%2Bvalue%3D',querySelector:()=>null};
  let request;
  globalThis.fetch=async(path,options)=>{request={path,options};return {status:201,ok:true,json:async()=>({item:{id:1}})};};
  assert.deepEqual(await workspaceRequest('/workspace/views',{method:'POST',body:{name:'Pending'}}),{item:{id:1}});
  assert.equal(request.options.headers['X-XSRF-TOKEN'],'encrypted+value=');
  assert.equal(request.options.credentials,'same-origin');
  assert.equal(request.options.headers.Accept,'application/json');
  assert.deepEqual(JSON.parse(request.options.body),{name:'Pending'});
 } finally {globalThis.fetch=originalFetch;if(originalDocument===undefined)delete globalThis.document;else globalThis.document=originalDocument;}
});
test('validation responses preserve actionable messages and unexpected failures hide server details',async()=>{
 const f=globalThis.fetch,d=globalThis.document;
 try{
  globalThis.document={cookie:'',querySelector:()=>({content:'meta-fallback'})};
  globalThis.fetch=async()=>({status:422,ok:false,json:async()=>({errors:{name:['Choose another name']}})});
  await assert.rejects(()=>workspaceRequest('/workspace/views'),error=>error.status===422&&error.message==='Choose another name');
  globalThis.fetch=async()=>({status:500,ok:false,json:async()=>({message:'PRIVATE SERVER DETAILS'})});
  await assert.rejects(()=>workspaceRequest('/workspace/views'),error=>error.status===500&&!error.message.includes('PRIVATE'));
 }finally{globalThis.fetch=f;if(d===undefined)delete globalThis.document;else globalThis.document=d;}
});
test('delete requests accept an empty successful response',async()=>{
 const f=globalThis.fetch,d=globalThis.document;
 try{globalThis.document={cookie:'',querySelector:()=>null};globalThis.fetch=async()=>({status:204,ok:true});assert.equal(await workspaceRequest('/workspace/views/1',{method:'DELETE'}),null);}
 finally{globalThis.fetch=f;if(d===undefined)delete globalThis.document;else globalThis.document=d;}
});
