document.getElementById('kar3d-panel')?.addEventListener('click', event => {
  const button = event.target.closest('[data-kar-picker]');
  if (!button || !window.wp?.media) return;
  event.preventDefault();
  const kind=button.dataset.karPicker;
  const panel=button.closest('#kar3d-panel');
  const picker=window.wp.media({
    title:kind==='poster'?'Резервная фотография':'Модель GLB/GLTF',
    button:{text:'Выбрать файл'},
    multiple:false,
    library:kind==='poster'?{type:'image'}:{type:['model/gltf-binary','model/gltf+json']},
  });
  picker.on('select',()=>{
    const file=picker.state().get('selection').first().toJSON();
    if(kind==='poster'?file.type==='image':/\.(glb|gltf)$/i.test(file.filename)) {
      panel.querySelector('[data-kar-media="'+kind+'"]').value=file.id;
    }
  });
  picker.open();
});
