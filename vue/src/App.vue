<template>
<div id="wp-site-sync">
    <div :class="message.type" v-if="displayMessage">
        <h4>{{message.text}}}</h4>
    </div>
    <h3>Remote Sites</h3>
    
    <p v-if="remoteSites.length == 0">No remote sites added</p>

    <ul>
        <li style="background:#FFF;padding:20px; border:1px solid #EEE;" v-for="(remoteSite,index) in remoteSites">
            <h3 style="margin-top:0px;">{{remoteSite.site_title}}</h3>
            <h4>URL: {{remoteSite.site_url}}</h4>
            <input type="password" v-model="remoteSite.site_password"/>
            <div style="display:flex;gap:10px;margin:10px 0px;">
            <button style="line-height: 0;" class="button action" @click="pull(remoteSite)"><img width="40" src="/wp-content/plugins/wpsitesync-main/pull.svg"/><p style="margin:0;">Pull</p></button>
            <button style="line-height: 0;" class="button action" @click="push(remoteSite)"><img width="40" src="/wp-content/plugins/wpsitesync-main/push.svg"/><p style="margin:0;">Push</p></button>
            </div>
            <div style="display:flex;gap:10px;">
            <button class="button action" @click="edit(remoteSite)">Edit Site</button>
            <button class="button action" @click="remove(index)">Delete Site</button>
            </div>
        </li>
    </ul>
    
    <button class="button action" @click="displayAddRemotePopup = !displayAddRemotePopup">Add Remote Site</button>
    
    <h3>Sync Settings</h3>
    <div class="form-field" style="margin-top:20px;">
        <input id="incremental" v-model="incremental" type="checkbox"/>
        <label for="incremental">Only update changed files</label>
    </div>

    <div class="form-field" style="margin-top:20px;">
        <input id="sync-database" v-model="syncDB" type="checkbox"/>
        <label for="sync-database">Sync Database</label>
    </div>
    
    <div class="form-field" style="margin-top:20px;">
        <input id="sync-themes" v-model="syncThemes" type="checkbox"/>
        <label for="sync-themes">Sync Themes Folder</label>
    </div>

    <div class="form-field" style="margin-top:20px;">
        <input id="sync-uploads" v-model="syncUploads" type="checkbox"/>
        <label for="sync-uploads">Sync Uploads Folder</label>
    </div>

     <div class="form-field" style="margin-top:20px;">
        <input id="sync-uploads" v-model="syncPlugins" type="checkbox"/>
        <label for="sync-uploads">Sync Plugins Folder</label>
    </div>

    <h3>Backups</h3>
    
    <p v-if="backups.length == 0">No Backups Stored</p>

    <ul>
        <li v-for="backup in backups">{{backup.dateTime}}<button style="margin-left:20px;" @click="restoreBackup(backup)" class="button action">Restore</button><button style="margin-left:10px;" @click="deleteBackup(backup)" class="button action">Delete</button></li>
    </ul>

    <div style="border:1px solid #007cba;position:absolute;top:40px;width:600px;height:480px;background:#FFF;padding:0px 20px;" class="add-remote-site" v-if="displayAddRemotePopup">
        <h3>Add New Remote Site</h3>
        <div @click="displayAddRemotePopup = false" style="position:absolute;right:10px;top:10px;cursor:pointer;">X</div>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="newRemoteTitle" placeholder="Site Title (EG: Live, Staging)"></input>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="newRemoteURL" placeholder="Site URL"></input>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="newRemoteUserName" placeholder="Site Admin Username"></input>
        <div>
            <input style="display:inline;" v-model="newRemoteStorePassword" type="checkbox"/>
            <span>Store remote password</span>
        </div>
        
        <p>Please note that the password will be stored in the database using a two way hash.  This means that it is breakable if you have the key. Only store the remote site's password on local sites, not on public servers!</p>
        <input type="password" style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-if="newRemoteStorePassword" v-model="newRemotePassword" placeholder="Site Admin Password"></input>
        <button class="button action" @click="addRemoteSite">Add Site</button>
    </div>
     <div style="border:1px solid #007cba;position:absolute;top:40px;width:600px;height:480px;background:#FFF;padding:0px 20px;" class="add-remote-site" v-if="displayEditPopup">
        <h3>Edit Remote Site</h3>
        <div @click="displayEditPopup = false" style="position:absolute;right:10px;top:10px;cursor:pointer;">X</div>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="currentSite.site_title" placeholder="Site Title (EG: Live, Staging)"></input>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="currentSite.site_url" placeholder="Site URL"></input>
        <input style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-model="currentSite.site_username" placeholder="Site Admin Username"></input>
        <div>
            <input style="display:inline;" v-model="currentSite.site_store_password" type="checkbox"/>
            <span>Store remote password</span>
        </div>
        
        <p>Please note that the password will be stored in the database using a two way hash.  This means that it is breakable if you have the key. Only store the remote site's password on local sites, not on public servers!</p>
        <input type="password" style="border:1px solid #007cba;display:block;width:100%;margin-bottom:20px;padding:10px;" v-if="currentSite.site_store_password" v-model="currentSite.site_password" placeholder="Site Admin Password"></input>
        <button class="button action" @click="updateSite">Update Site</button>
    </div>
   
</div>


</template>
<script setup>

import {ref,onMounted} from 'vue';

const remoteSites = ref([]);
const syncDB = ref(true);
const syncThemes = ref(true);
const syncUploads = ref(true);
const syncPlugins = ref(true);
const displayAddRemotePopup = ref(false);
const displayEditPopup = ref(false);
const newRemoteTitle = ref('');
const newRemoteURL = ref('');
const newRemoteUserName = ref('');
const newRemotePassword = ref('');
const newRemoteStorePassword = ref(true);
const currentSite = ref({});
const backups = ref([]);
const displayMessage = ref(false);
const message = ref('');
const incremental = ref(true);

onMounted(async () => {
    const response = await fetch(ajaxurl+'?action=wpss_get_sites');
    const json = await response.json()
    remoteSites.value = json; 

    const backupsResponse = await fetch(ajaxurl+'?action=wpss_get_backups');
    const backupsFolders = await backupsResponse.json()
    backups.value = backupsFolders; 
})
const addRemoteSite = async () => {
    const formData = new FormData();
    formData.append('site_title', newRemoteTitle.value);
    formData.append('site_url', newRemoteURL.value);
    formData.append('site_username', newRemoteUserName.value);
    formData.append('site_store_password', newRemoteStorePassword.value);
    formData.append('site_password', newRemotePassword.value);
    
    const response = await fetch(ajaxurl +'?action=wpss_store_new_site',{
        method:'POST',
        body:formData 
    })

    remoteSites.value.push({
        site_title : newRemoteTitle.value,
        site_url: newRemoteURL.value,
        site_username : newRemoteUserName.value,
        site_password: newRemotePassword.value,
        site_stor_password : newRemoteStorePassword.value
    })

    displayAddRemotePopup.value = false; 
    newRemoteTitle.value = '';
    newRemoteURL.value = '';
    newRemoteUserName.value = '';
    newRemotePassword.value = '';
    newRemoteStorePassword.value = true;

}

const updateSite = async () => {

    const index = remoteSites.value.indexOf(currentSite.value);
    const formData = new FormData();
    formData.append('index', index);
    formData.append('site_title', currentSite.value.site_title);
    formData.append('site_url', currentSite.value.site_url);
    formData.append('site_username', currentSite.value.site_username);
    formData.append('site_store_password', currentSite.value.site_store_password);
    formData.append('site_password', currentSite.value.site_password);

    const response = await fetch(ajaxurl +'?action=wpss_update_site',{
        method:'POST',
        body:formData 
    })
}

const edit = (site) => {
    currentSite.value = site;
    displayEditPopup.value = true;
}

const restoreBackup = (backup) => {

}

const deleteBackup = (backup) => {

}

const remove = async (index) => {
     const conf = confirm('Are you sure you want to delete this site?');

     if(conf) {
       
       const response = await fetch(ajaxurl +'?action=wpss_delete_site&index='+index,{
        method:'GET'
       })

       remoteSites.value.splice(index,1);
     }
    
}
const displayMessagePopup = (currentMessage) => {
     message.value = currentMessage;

     displayMessage.value = true;

     setTimeout(() => {
       displayMessage.value = false;
     },10000)
}
const pull = async (site) => {
    
    const formData = new FormData();

    formData.append('site_url', site.site_url);
    formData.append('site_username', site.site_username);
    formData.append('site_password', site.site_password);
    formData.append('sync_db', syncDB.value);
    formData.append('sync_themes', syncThemes.value);
    formData.append('sync_plugins', syncPlugins.value);
    formData.append('sync_uploads', syncUploads.value);
      formData.append('incremental', incremental.value);

    const response = await fetch(ajaxurl +'?action=wpss_pull',{
        method:'POST',
        body:formData 
    })

    const json = await response.json();

    displayMessagePopup(json);
}

const push = async (site) => {
  const formData = new FormData();

    formData.append('site_url', site.site_url);
    formData.append('site_username', site.site_username);
    formData.append('site_password', site.site_password);
    formData.append('sync_db', syncDB.value);
    formData.append('sync_themes', syncThemes.value);
    formData.append('sync_plugins', syncPlugins.value);
    formData.append('sync_uploads', syncUploads.value);
      formData.append('incremental', incremental.value);

    const response = await fetch(ajaxurl +'?action=wpss_push',{
        method:'POST',
        body:formData 
    })

    const json = await response.json();

    displayMessagePopup(json);
}

</script>