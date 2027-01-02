(()=>{
  const q=(selector,root=document)=>root.querySelector(selector);
  const qa=(selector,root=document)=>[...root.querySelectorAll(selector)];

  const navToggle=q('[data-nav-toggle]');
  const nav=q('[data-nav]');
  navToggle?.addEventListener('click',()=>{
    const open=nav?.classList.toggle('open')||false;
    navToggle.setAttribute('aria-expanded',open?'true':'false');
  });

  qa('[data-nav] a').forEach(link=>link.addEventListener('click',()=>{
    nav?.classList.remove('open');
    navToggle?.setAttribute('aria-expanded','false');
  }));

  nav?.closest('.nav')?.addEventListener('keydown',event=>{
    if(event.key!=='Escape'||!nav.classList.contains('open')) return;
    nav.classList.remove('open');
    navToggle.setAttribute('aria-expanded','false');
    navToggle.focus();
  });

  const catalogType=q('[data-catalog-type]');
  const catalogLocation=q('[data-catalog-location]');
  if(catalogType && catalogLocation){
    const syncCatalogType=()=>{
      if(catalogLocation.value) catalogType.value=catalogLocation.value==='PO'?'po':'ready';
    };
    catalogLocation.addEventListener('change',syncCatalogType);
    catalogType.addEventListener('change',()=>{
      const locationType=catalogLocation.value==='PO'?'po':'ready';
      if(catalogType.value && catalogType.value!==locationType) catalogLocation.value='';
    });
    syncCatalogType();
  }

  const closeToast=toast=>{
    if(!toast) return;
    toast.classList.add('toast-hide');
    window.setTimeout(()=>toast.remove(),220);
  };

  qa('[data-toast]').forEach(toast=>{
    q('[data-toast-close]',toast)?.addEventListener('click',()=>closeToast(toast));
    const timeout=Number(toast.dataset.timeout||0);
    if(timeout>0) window.setTimeout(()=>closeToast(toast),timeout);
  });

  const storageWarning=q('[data-storage-warning]');
  if(storageWarning){
    let alreadyShown=false;
    try{
      alreadyShown=sessionStorage.getItem('lotus-storage-warning')==='1';
      if(!alreadyShown) sessionStorage.setItem('lotus-storage-warning','1');
    }catch(_){}
    if(!alreadyShown) storageWarning.showModal();
  }

  const toastStack=q('.toast-stack');
  const processingToast=q('[data-processing-toast]');
  const processingTitle=q('[data-processing-title]',processingToast||document);

  // Processing toast harus benar-benar hidden saat page load. CSS global juga
  // menghormati atribut [hidden] agar tidak kalah oleh .toast { display:flex }.
  if(processingToast){
    processingToast.hidden=true;
    processingToast.setAttribute('aria-hidden','true');
  }

  const showProcessing=(text='Memproses…')=>{
    if(!processingToast) return;
    if(processingTitle) processingTitle.textContent=text;
    processingToast.classList.remove('toast-hide');
    processingToast.hidden=false;
    processingToast.setAttribute('aria-hidden','false');
  };

  const hideProcessing=()=>{
    if(!processingToast) return;
    processingToast.hidden=true;
    processingToast.setAttribute('aria-hidden','true');
  };

  const showClientToast=(message,type='success',timeout=4500)=>{
    if(!toastStack) return;
    const toast=document.createElement('div');
    toast.className=`toast ${type==='error'?'toast-error':'toast-success'}`;
    toast.dataset.toast='';
    const content=document.createElement('div');
    content.textContent=message;
    const button=document.createElement('button');
    button.type='button';
    button.className='toast-close';
    button.textContent='×';
    button.setAttribute('aria-label','Tutup notifikasi');
    button.addEventListener('click',()=>closeToast(toast));
    toast.append(content,button);
    toastStack.append(toast);
    if(timeout>0) window.setTimeout(()=>closeToast(toast),timeout);
  };

  // Required fields memakai indikator dan validasi GBUKR, bukan popup bawaan browser.
  const refreshRequiredMarks=(root=document)=>{
    qa('.required-star[data-auto-required]',root).forEach(star=>star.remove());
    qa('input[required],select[required],textarea[required]',root).forEach(control=>{
      if(control.type==='hidden') return;
      const field=control.closest('.field');
      const label=field?.querySelector('[data-field-label],label') || control.closest('label') || (control.id ? q(`label[for="${CSS.escape(control.id)}"]`, root) : null);
      if(!label || label.querySelector('.required-star')) return;
      const star=document.createElement('span');
      star.className='required-star';
      star.dataset.autoRequired='1';
      star.textContent=' *';
      star.setAttribute('aria-hidden','true');
      label.append(star);
    });
  };

  const controlLabel=control=>{
    const label=control.closest('.field')?.querySelector('[data-field-label],label') || control.closest('label') || (control.id ? q(`label[for="${CSS.escape(control.id)}"]`) : null);
    return (label?.childNodes?.[0]?.textContent||label?.textContent||control.getAttribute('aria-label')||control.name||'Field').replace('*','').trim();
  };

  const clientValidationMessage=control=>{
    const label=controlLabel(control);
    const validity=control.validity;
    if(validity.valueMissing) return `${label} wajib diisi.`;
    if(validity.typeMismatch && control.type==='email') return 'Masukkan alamat email yang valid.';
    if(validity.rangeUnderflow) return `${label} minimal ${control.min}.`;
    if(validity.rangeOverflow) return `${label} maksimal ${control.max}.`;
    if(validity.tooShort) return `${label} minimal ${control.minLength} karakter.`;
    if(validity.tooLong) return `${label} maksimal ${control.maxLength} karakter.`;
    if(validity.stepMismatch) return `${label} memiliki format angka yang tidak sesuai.`;
    if(validity.patternMismatch) return `${label} belum sesuai format yang diminta.`;
    if(validity.badInput) return `${label} belum diisi dengan format yang benar.`;
    return `${label} belum valid.`;
  };

  const clearFieldError=control=>{
    control.classList.remove('is-invalid');
    control.removeAttribute('aria-invalid');
    control.closest('.field')?.querySelector('.field-error[data-client-error]')?.remove();
  };

  const renderFieldError=control=>{
    clearFieldError(control);
    const field=control.closest('.field');
    const message=clientValidationMessage(control);
    control.classList.add('is-invalid');
    control.setAttribute('aria-invalid','true');
    if(field){
      const error=document.createElement('div');
      error.className='field-error';
      error.dataset.clientError='1';
      error.textContent=message;
      field.append(error);
    }
    return message;
  };

  qa('form').forEach(form=>{
    form.noValidate=true;
    qa('input,select,textarea',form).forEach(control=>{
      ['input','change'].forEach(eventName=>control.addEventListener(eventName,()=>{
        if(control.checkValidity()) clearFieldError(control);
      }));
    });
    form.addEventListener('submit',event=>{
      const invalid=qa('input,select,textarea',form).filter(control=>!control.disabled && !control.checkValidity());
      if(invalid.length===0) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      const messages=invalid.map(renderFieldError);
      showClientToast(messages[0]||'Periksa kembali field yang wajib diisi.','error',6500);
      invalid[0]?.focus({preventScroll:true});
      invalid[0]?.scrollIntoView({behavior:'smooth',block:'center'});
    });
  });

  const productType=q('[data-product-type]');
  const closePo=q('[data-close-po]');
  const poPeriodFields=qa('[data-po-period]');
  const readyStockFields=qa('[data-required-when-ready]');
  const productCountry=q('[data-product-country]');
  const syncProductRequirements=()=>{
    if(!productType) return;
    const isPo=productType.value==='po';
    if(closePo) closePo.required=isPo;
    poPeriodFields.forEach(field=>{
      field.hidden=!isPo;
      q('input',field).disabled=!isPo;
    });
    readyStockFields.forEach(control=>control.required=productType.value!==''&&!isPo);
    refreshRequiredMarks();
  };
  const syncProductCurrencySymbol=()=>{
    if(!productCountry) return;
    const symbol=productCountry.selectedOptions?.[0]?.dataset.currencySymbol||'';
    qa('[data-foreign-price-label]').forEach(label=>label.textContent=`Harga mata uang asal (${symbol})`);
  };
  productType?.addEventListener('change',syncProductRequirements);
  productCountry?.addEventListener('change',syncProductCurrencySymbol);
  syncProductRequirements();
  syncProductCurrencySymbol();
  refreshRequiredMarks();

  qa('[data-bulk-adjustment-form]').forEach(form=>{
    const mode=q('[data-bulk-adjustment-mode]',form);
    const sharedWrap=q('[data-bulk-shared-amount]',form);
    const sharedInput=q('input[name="shared_amount_idr"]',form);
    const help=q('[data-bulk-amount-help]',form);
    const customHeading=q('[data-bulk-custom-heading]',form);
    const customCells=qa('[data-bulk-custom-cell]',form);
    const customInputs=qa('[data-bulk-custom-amount]',form);

    const sync=()=>{
      const isCustom=mode?.value==='custom';
      if(sharedWrap) sharedWrap.hidden=isCustom;
      if(sharedInput){ sharedInput.disabled=isCustom; sharedInput.required=!isCustom; }
      if(customHeading) customHeading.hidden=!isCustom;
      customCells.forEach(cell=>cell.hidden=!isCustom);
      customInputs.forEach(input=>{ input.disabled=!isCustom; input.required=isCustom && !!q(`input[name="order_ids[]"][value="${input.name.match(/\[(\d+)\]/)?.[1]}"]`,form)?.checked; });
      if(help && !isCustom) help.textContent=mode?.value==='per_item' ? 'Nominal akan dikali Qty pada masing-masing order.' : 'Nominal yang sama akan dibuat satu kali untuk setiap customer yang dipilih.';
      refreshRequiredMarks();
    };

    qa('input[name="order_ids[]"]',form).forEach(check=>check.addEventListener('change',sync));
    mode?.addEventListener('change',sync);
    sync();
  });

  const confirmDialog=q('#confirm-dialog');
  const confirmTitle=q('#confirm-title');
  const confirmMessage=q('#confirm-message');
  const confirmYes=q('#confirm-yes');
  const confirmNo=q('#confirm-no');
  let confirmAction=null;

  const openConfirm=(message,action,title='Konfirmasi')=>{
    if(!confirmDialog){action();return;}
    if(confirmTitle) confirmTitle.textContent=title;
    if(confirmMessage) confirmMessage.textContent=message||'Lanjutkan tindakan ini?';
    confirmAction=action;
    confirmDialog.showModal();
  };

  confirmYes?.addEventListener('click',()=>{
    const action=confirmAction;
    confirmAction=null;
    confirmDialog?.close();
    action?.();
  });

  confirmNo?.addEventListener('click',()=>{
    confirmAction=null;
    confirmDialog?.close();
  });

  qa('[data-dialog-close]').forEach(button=>button.addEventListener('click',()=>button.closest('dialog')?.close()));

  // Import legacy wajib memilih tepat satu tujuan GO sebelum request dikirim.
  qa('[data-go-choice-form]').forEach(form=>{
    const existing=q('[data-go-existing]',form);
    const fresh=q('[data-go-new]',form);
    const clear=()=>{
      [existing,fresh].forEach(control=>{
        if(!control) return;
        control.classList.remove('is-invalid');
        control.removeAttribute('aria-invalid');
      });
    };
    existing?.addEventListener('change',clear);
    fresh?.addEventListener('input',clear);
    form.addEventListener('submit',event=>{
      const hasExisting=!!existing?.value;
      const hasNew=!!fresh?.value.trim();
      if(hasExisting !== hasNew) return;

      event.preventDefault();
      event.stopImmediatePropagation();
      [existing,fresh].forEach(control=>{
        if(!control) return;
        control.classList.add('is-invalid');
        control.setAttribute('aria-invalid','true');
      });

      const message=hasExisting
        ? 'Pilih salah satu saja: gunakan GO yang sudah ada atau buat GO baru. Hapus salah satu pilihan sebelum melanjutkan.'
        : 'Import belum dijalankan karena GO belum ditentukan. Pilih GO yang sudah ada atau isi nama GO baru terlebih dahulu.';
      openConfirm(message,()=>{
        (hasExisting ? fresh : existing)?.focus();
      },hasExisting ? 'Pilih satu GO' : 'GO wajib dipilih');
    },true);
  });

  // Jika sebuah view lupa memberi konfirmasi pada DELETE, tetap paksa konfirmasi global.
  qa('form').forEach(form=>{
    const methodOverride=q('input[name="_method"]',form)?.value?.toUpperCase();
    if(methodOverride==='DELETE' && !form.dataset.confirm){
      form.dataset.confirm='Hapus data ini? Tindakan ini tidak dapat dibatalkan.';
    }
  });

  const dirtyForms=new Set();
  // Bulk checkbox helper untuk cleanup tabel.
  qa('[data-check-all]').forEach(master=>{
    const group=master.dataset.checkAll;
    const members=()=>qa(`[data-check-group="${group}"]:not(:disabled)`);
    master.addEventListener('change',()=>members().forEach(item=>{item.checked=master.checked;}));
    members().forEach(item=>item.addEventListener('change',()=>{
      const rows=members();
      master.checked=rows.length>0 && rows.every(row=>row.checked);
      master.indeterminate=rows.some(row=>row.checked) && !master.checked;
    }));
  });

  const unsavedToast=q('[data-unsaved-toast]');
  const syncUnsavedIndicator=()=>{
    if(!unsavedToast) return;
    const visible=dirtyForms.size>0;
    unsavedToast.hidden=!visible;
    unsavedToast.setAttribute('aria-hidden',visible?'false':'true');
  };

  const isMutationForm=form=>{
    const method=(form.getAttribute('method')||'get').toLowerCase();
    return method!=='get' && method!=='dialog' && !form.hasAttribute('data-no-dirty-guard');
  };

  qa('form').forEach(form=>{
    if(!isMutationForm(form)) return;

    form.addEventListener('input',event=>{
      const target=event.target;
      if(target instanceof HTMLInputElement && ['hidden','submit','button'].includes(target.type)) return;
      dirtyForms.add(form);
      syncUnsavedIndicator();
    });

    form.addEventListener('change',event=>{
      const target=event.target;
      if(target instanceof HTMLInputElement && target.type==='hidden') return;
      dirtyForms.add(form);
      syncUnsavedIndicator();
    });
  });

  const otherDirtyForms=form=>[...dirtyForms].filter(item=>item!==form);

  // Satu handler konfirmasi untuk logout/destructive action dan untuk mencegah perubahan pada form lain hilang.
  qa('form').forEach(form=>form.addEventListener('submit',event=>{
    if(event.defaultPrevented || form.method==='dialog' || form.dataset.confirmed==='1') return;

    const otherDirty=otherDirtyForms(form);
    const targetEmail=form.hasAttribute('data-confirm-merge') ? q('[name="target_email"]',form)?.value.trim() : '';
    const explicitMessage=targetEmail
      ? `Yakin ingin menggabungkan data ke ${targetEmail}? Order, tagihan, dan pembayaran akan dipindahkan. Kamu bisa mengurungkan tindakan ini selama 10 detik.`
      : form.dataset.confirm||'';
    let message=explicitMessage;
    let title=form.dataset.confirmTitle||'Konfirmasi';

    if(otherDirty.length>0){
      const dirtyWarning='Ada perubahan pada form lain yang belum disimpan. Jika dilanjutkan, perubahan tersebut akan hilang.';
      message=message ? `${message} ${dirtyWarning}` : dirtyWarning;
      if(!explicitMessage) title='Perubahan belum disimpan';
    }

    if(!message) return;

    event.preventDefault();
    const submitter=event.submitter;
    openConfirm(message,()=>{
      form.dataset.confirmed='1';
      try{
        form.requestSubmit(submitter||undefined);
      }finally{
        delete form.dataset.confirmed;
      }
    },title);
  }));

  let activeSubmission=null;
  const submissionTokens=new WeakMap();
  const unlockSubmission=()=>{
    if(!activeSubmission) return;
    const {form,buttons,timer}=activeSubmission;
    window.clearTimeout(timer);
    form.removeAttribute('aria-busy');
    buttons.forEach(button=>button.disabled=false);
    activeSubmission=null;
    hideProcessing();
  };

  document.addEventListener('submit',event=>{
    if(!activeSubmission || !(event.target instanceof HTMLFormElement)) return;
    if(event.target.method==='get' || event.target.method==='dialog') return;
    event.preventDefault();
    event.stopImmediatePropagation();
  },true);

  document.addEventListener('submit',async event=>{
    const form=event.target;
    if(event.defaultPrevented || !(form instanceof HTMLFormElement) || form.hasAttribute('data-async-form')) return;
    const submitter=event.submitter;
    const method=(submitter?.getAttribute('formmethod')||form.method).toLowerCase();
    if(method!=='post') return;
    const url=new URL(submitter?.getAttribute('formaction')||form.action,location.href);
    const target=submitter?.getAttribute('formtarget')||form.target;
    if(url.origin!==location.origin || (target && target!=='_self')) return;

    const dialog=form.closest('dialog[open]');
    if(dialog && toastStack && toastStack.parentElement!==dialog){
      const originalParent=toastStack.parentElement;
      dialog.append(toastStack);
      dialog.addEventListener('close',()=>originalParent.append(toastStack),{once:true});
    }

    const buttons=Array.from(form.elements).filter(button=>['submit','image'].includes(button.type) && !button.disabled);
    form.setAttribute('aria-busy','true');
    showProcessing(form.dataset.loadingText||'Memproses data…');

    if(form.hasAttribute('data-download-form')){
      activeSubmission={form,buttons,timer:window.setTimeout(unlockSubmission,4500)};
      return;
    }

    event.preventDefault();
    const data=new FormData(form,submitter||undefined);
    buttons.forEach(button=>button.disabled=true);
    const multipart=(submitter?.getAttribute('formenctype')||form.enctype)==='multipart/form-data';
    const controller=new AbortController();
    const timeout=multipart?120000:30000;
    activeSubmission={form,buttons,timer:window.setTimeout(()=>controller.abort(),timeout)};
    let token=submissionTokens.get(form);
    if(!token){
      token=Array.from(crypto.getRandomValues(new Uint8Array(16)),byte=>byte.toString(16).padStart(2,'0')).join('');
      submissionTokens.set(form,token);
    }

    let destination;
    try{
      const response=await fetch(url,{
        method:'POST',
        body:multipart?data:new URLSearchParams(data),
        headers:{'X-Lotus-Submission':token},
        redirect:'error',
        signal:controller.signal,
      });
      if(response.ok){
        const result=await response.json();
        if(typeof result.redirect!=='string') throw new Error();
        destination=result.redirect;
      }else if(response.status===409){
        showClientToast('Permintaan ini sudah diterima. Cek hasilnya di daftar data sebelum mencoba lagi.','error',0);
      }else if(response.status>=400 && response.status<500){
        submissionTokens.delete(form);
        const message={
          403:'Data gagal disimpan karena akses ditolak.',
          413:'Data gagal disimpan karena ukuran unggahan terlalu besar.',
          419:'Sesi sudah habis. Muat ulang halaman sebelum menyimpan lagi.',
          429:'Terlalu banyak permintaan. Tunggu sebentar sebelum menyimpan lagi.',
        }[response.status]||'Data gagal disimpan. Periksa isian lalu coba kembali.';
        showClientToast(message,'error',0);
      }else{
        showClientToast('Server mengalami gangguan. Penyimpanan belum bisa dipastikan. Cek daftar data sebelum mengirim ulang.','error',0);
      }
    }catch(_){
      const reason=controller.signal.aborted?'Server belum merespons dalam batas waktu.':'Respons dari server tidak diterima.';
      showClientToast(reason+' Penyimpanan belum bisa dipastikan. Cek daftar data sebelum mengirim ulang.','error',0);
    }finally{
      if(!destination) unlockSubmission();
    }

    if(destination){
      window.clearTimeout(activeSubmission.timer);
      activeSubmission.completed=true;
      activeSubmission.timer=window.setTimeout(unlockSubmission,4500);
      hideProcessing();
      dirtyForms.clear();
      syncUnsavedIndicator();
      location.assign(destination);
    }
  });

  const shouldGuardLink=anchor=>{
    if(dirtyForms.size===0) return false;
    if(anchor.hasAttribute('download') || anchor.target==='_blank' || anchor.dataset.noDirtyGuard!==undefined) return false;
    const href=anchor.getAttribute('href');
    if(!href || href.startsWith('#') || href.startsWith('javascript:')) return false;
    try{
      const url=new URL(anchor.href,window.location.href);
      return url.origin===window.location.origin && url.href!==window.location.href;
    }catch(_){return false;}
  };

  document.addEventListener('click',event=>{
    const anchor=event.target.closest('a[href]');
    if(!anchor || !shouldGuardLink(anchor)) return;
    event.preventDefault();
    const destination=anchor.href;
    openConfirm('Ada perubahan yang belum disimpan. Tinggalkan halaman dan buang perubahan tersebut?',()=>{
      dirtyForms.clear();
      syncUnsavedIndicator();
      window.location.href=destination;
    },'Perubahan belum disimpan');
  });

  // Browser mengharuskan dialog native untuk refresh/close-tab. Internal navigation tetap memakai modal GBUKR.
  window.addEventListener('beforeunload',event=>{
    if(dirtyForms.size===0) return;
    event.preventDefault();
    event.returnValue='';
  });

  // Browser dapat mengembalikan halaman dari bfcache setelah submit/download.
  // Reset state UI agar toast loading dan tombol tidak tertinggal dalam kondisi aktif.
  window.addEventListener('pageshow',event=>{
    if(!event.persisted) return;
    if(activeSubmission?.completed) submissionTokens.delete(activeSubmission.form);
    unlockSubmission();
  });

  const mergeCountdown=q('[data-merge-countdown]');
  const mergeComplete=q('[data-merge-complete]');
  if(mergeCountdown && mergeComplete){
    const cancelForm=q('[data-merge-cancel]');
    const cancelButton=q('button[type="submit"]',cancelForm||document);
    const completeButton=q('button[type="submit"]',mergeComplete);
    const deadline=performance.now()+Number(mergeCountdown.dataset.mergeCountdown);
    let cancelling=false;
    cancelForm?.addEventListener('submit',()=>{
      cancelling=true;
      mergeCountdown.textContent='Mengurungkan penggabungan…';
    });
    const updateCountdown=()=>{
      const remaining=deadline-performance.now();
      if(remaining>0){
        if(!cancelling) mergeCountdown.textContent=`Data akan digabung dalam ${Math.min(10,Math.ceil(remaining/1000))} detik.`;
        window.setTimeout(updateCountdown,Math.min(250,remaining));
        return;
      }
      if(cancelForm) cancelButton.disabled=true;
      completeButton.disabled=false;
      if(!cancelling){
        mergeCountdown.textContent='Waktu urungkan telah berakhir. Memeriksa hasil…';
        mergeComplete.requestSubmit();
      }
    };
    updateCountdown();
  }

  const proofInput=q('[data-proof-input]');
  const proofPreview=q('[data-proof-preview]');
  let proofObjectUrl=null;
  proofInput?.addEventListener('change',()=>{
    if(!proofPreview) return;
    if(proofObjectUrl){URL.revokeObjectURL(proofObjectUrl);proofObjectUrl=null;}
    proofPreview.replaceChildren();
    const file=proofInput.files?.[0];
    if(!file){proofPreview.hidden=true;return;}
    proofObjectUrl=URL.createObjectURL(file);
    const label=document.createElement('div');
    label.className='proof-preview-label';
    label.textContent=file.name;
    proofPreview.append(label);
    if(file.type.startsWith('image/')){
      const img=document.createElement('img');
      img.className='proof-image';
      img.src=proofObjectUrl;
      img.alt='Preview bukti transfer';
      proofPreview.append(img);
    }else if(file.type==='application/pdf'){
      const frame=document.createElement('iframe');
      frame.className='proof-frame proof-frame-small';
      frame.src=proofObjectUrl+'#toolbar=0';
      frame.title='Preview bukti transfer PDF';
      proofPreview.append(frame);
    }
    proofPreview.hidden=false;
  });


  qa('[data-image-upload]').forEach(uploader=>{
    const input=q('input[type="file"]',uploader);
    const preview=q('[data-image-preview]',uploader);
    if(!preview) return;

    const image=q('img',preview);
    const filename=q('[data-image-filename]',uploader);
    let objectUrl;
    const syncPreview=()=>{
      if(objectUrl) URL.revokeObjectURL(objectUrl);
      const file=input.files[0];
      filename.textContent=file?.name || 'Belum ada file dipilih';
      objectUrl=file ? URL.createObjectURL(file) : null;
      preview.hidden=!objectUrl;
      if(objectUrl) image.src=objectUrl;
      else image.removeAttribute('src');
    };
    input.addEventListener('change',syncPreview);
    syncPreview();
  });

  const galleryFiles=q('[data-proof-gallery-files]');
  if(galleryFiles){
    const captions=q('[data-proof-gallery-captions]',galleryFiles.form);
    const selection=q('[data-image-filename]',galleryFiles.closest('[data-image-upload]'));
    const limit=Number(galleryFiles.dataset.proofGalleryFiles);
    let previousCaptions=JSON.parse(captions.dataset.previousCaptions);
    const selected=new Map();
    let nextId=0;

    const syncSelection=(message='')=>{
      const transfer=new DataTransfer();
      let index=0;
      for(const {file,labelText,thumbnail} of selected.values()){
        transfer.items.add(file);
        index++;
        labelText.textContent=`Keterangan foto ${index}`;
        thumbnail.alt=`Preview foto ${index}`;
      }
      galleryFiles.files=transfer.files;
      captions.hidden=selected.size===0;
      selection.textContent=message || (selected.size ? `${selected.size} foto dipilih` : 'Belum ada file dipilih');
      refreshRequiredMarks(captions);
    };

    galleryFiles.addEventListener('change',()=>{
      const additions=new Map();
      for(const file of galleryFiles.files){
        const key=JSON.stringify([file.name,file.size,file.lastModified,file.type]);
        if(!selected.has(key)) additions.set(key,file);
      }
      if(selected.size+additions.size>limit){
        syncSelection(`Maksimal ${limit} foto. ${selected.size} foto sebelumnya tetap dipilih.`);
        return;
      }
      for(const [key,file] of additions){
        const card=document.createElement('article');
        card.className='proof-photo-card';
        const thumbnail=document.createElement('img');
        const url=URL.createObjectURL(file);
        thumbnail.src=url;
        const filename=document.createElement('p');
        filename.className='small muted';
        filename.textContent=file.name;
        const field=document.createElement('div');
        field.className='field';
        const label=document.createElement('label');
        const labelText=document.createElement('span');
        const caption=document.createElement('input');
        caption.id=`proof-gallery-caption-${nextId++}`;
        caption.name='captions[]';
        caption.className='input';
        caption.maxLength=500;
        caption.required=true;
        caption.value=previousCaptions?.[selected.size] ?? '';
        label.htmlFor=caption.id;
        label.append(labelText);
        field.append(label,caption);
        const remove=document.createElement('button');
        remove.type='button';
        remove.className='proof-photo-remove';
        remove.textContent='×';
        remove.setAttribute('aria-label',`Lepas ${file.name}`);
        remove.title='Lepas foto';
        remove.addEventListener('click',()=>{
          selected.delete(key);
          URL.revokeObjectURL(url);
          card.remove();
          syncSelection();
          galleryFiles.focus();
        });
        card.append(thumbnail,filename,field,remove);
        captions.append(card);
        selected.set(key,{file,labelText,thumbnail});
      }
      previousCaptions=[];
      syncSelection();
    });
  }

  // Field Tagihan Tambahan hanya tampil sesuai jenis yang dipilih.
  qa('[data-adjustment-form]').forEach(form=>{
    const reason=q('[data-adjustment-reason]',form);
    const sync=()=>{
      const value=reason?.value||'tax';
      const showWeight=['weight','weight_rate'].includes(value);
      const showRate=['rate','weight_rate'].includes(value);
      const showShipping=value==='shipping_actual';
      qa('[data-adjustment-field]',form).forEach(wrap=>{
        const type=wrap.dataset.adjustmentField;
        const show=(type==='weight'&&showWeight)||(type==='rate'&&showRate)||(type==='shipping'&&showShipping);
        wrap.hidden=!show;
        qa('input,select,textarea',wrap).forEach(control=>{control.disabled=!show;control.required=show && !control.name.startsWith('estimated_shipping');});
      });
      const notes=q('[data-adjustment-notes] textarea',form);if(notes) notes.required=value==='other';
      refreshRequiredMarks(form);
    };
    reason?.addEventListener('change',sync);sync();
  });

  const calc=q('#calculator-form');
  if(calc){
    calc.addEventListener('submit',async event=>{
      event.preventDefault();
      if(calc.dataset.submitting==='1') return;
      calc.dataset.submitting='1';

      const out=q('#calc-output');
      const breakdown=q('#calc-breakdown');
      const button=q('button[type="submit"]',calc);
      button.disabled=true;
      const original=button.textContent;
      button.textContent='Menghitung…';
      showProcessing('Menghitung estimasi…');

      try{
        const res=await fetch(calc.action,{
          method:'POST',
          headers:{'Accept':'application/json','X-CSRF-TOKEN':q('input[name="_token"]',calc).value},
          body:new FormData(calc)
        });
        const data=await res.json();
        if(!res.ok) throw new Error(data.message||'Periksa input kalkulator.');
        const rupiah=new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0});
        q('#calc-total').textContent=rupiah.format(data.total_idr);
        q('#calc-detail').textContent=`Kurs: ${new Intl.NumberFormat('id-ID',{maximumFractionDigits:4}).format(data.rate)}`;
        q('#calc-item-price').textContent=rupiah.format(data.item_price_idr);
        q('#calc-admin-fee').textContent=rupiah.format(data.admin_fee_share_idr);
        q('#calc-shipping').textContent=rupiah.format(data.shipping_share_idr);
        breakdown.hidden=false;
        out.hidden=false;
      }catch(err){
        out.hidden=false;
        q('#calc-total').textContent='Belum dapat dihitung';
        q('#calc-detail').textContent=err.message;
        breakdown.hidden=true;
      }finally{
        calc.dataset.submitting='0';
        button.disabled=false;
        button.textContent=original;
        hideProcessing();
      }
    });

    const country=q('#country_id',calc);
    const shipping=q('#shipping_option_id',calc);
    country?.addEventListener('change',()=>{
      const id=country.value;
      const symbol=country.selectedOptions?.[0]?.dataset.currencySymbol||'';
      const prefix=q('[data-currency-prefix]',calc);
      if(prefix) prefix.textContent=symbol;
      qa('option[data-country]',shipping).forEach(option=>option.hidden=option.dataset.country!==id);
      const first=qa('option[data-country]',shipping).find(option=>!option.hidden);
      shipping.value=first?.value||'';
    });
    country?.dispatchEvent(new Event('change'));
  }

  // Mini cart desktop: ringkasan cepat tanpa memaksa user meninggalkan halaman produk.
  qa('[data-cart-nav]').forEach(wrap=>{
    const pop=q('[data-cart-popover]',wrap);
    if(!pop) return;
    let loaded=false;
    const load=async()=>{
      pop.hidden=false;
      if(loaded) return;
      pop.innerHTML='<div class="small muted">Memuat keranjang…</div>';
      try{
        const res=await fetch(pop.dataset.url,{headers:{'Accept':'application/json'}});
        if(!res.ok) throw new Error('Gagal memuat');
        const data=await res.json();
        const esc=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
        const money=value=>'Rp'+new Intl.NumberFormat('id-ID').format(Number(value||0));
        const items=(data.items||[]).map(item=>`<div class="mini-cart-item"><div><strong>${esc(item.name)}</strong><div class="small muted">${esc(item.variant)} · ${item.qty} item</div></div><strong>${money(item.subtotal)}</strong></div>`).join('');
        pop.innerHTML=data.count>0 ? `<div class="mini-cart-list">${items}</div><div class="mini-cart-footer"><div><div class="small muted">${data.count} item</div><strong>${money(data.total)}</strong></div><a class="btn btn-primary btn-sm" href="/cart">Lihat Keranjang</a></div>` : '<div class="empty">Keranjang masih kosong.</div>';
        loaded=true;
      }catch(_){ pop.innerHTML='<div class="small muted">Ringkasan keranjang belum dapat dimuat.</div>'; }
    };
    wrap.addEventListener('mouseenter',load);
    wrap.addEventListener('mouseleave',()=>{pop.hidden=true;});
    wrap.addEventListener('focusin',load);
    wrap.addEventListener('focusout',event=>{if(!wrap.contains(event.relatedTarget)) pop.hidden=true;});
  });

  // Progress import background. Browser tidak menunggu proses XLSX besar selesai.
  qa('[data-import-run]').forEach(card=>{
    const url=card.dataset.statusUrl;
    const statusEl=q('.import-run-status',card);
    const bar=q('.import-progress-bar',card);
    const detail=q('.import-run-detail',card);
    if(!url || !statusEl || !bar || !detail) return;

    let currentState=String(statusEl.dataset.importStatus||'').toLowerCase();
    let stopped=['completed','failed','rolled_back'].includes(currentState);
    const poll=async()=>{
      if(stopped) return;
      try{
        const res=await fetch(url,{headers:{'Accept':'application/json'}});
        if(!res.ok) throw new Error('Status import tidak dapat dibaca.');
        const data=await res.json();
        currentState=String(data.status||'').toLowerCase();
        statusEl.dataset.importStatus=currentState;
        statusEl.textContent=String(data.status_label||'Sedang diproses');
        statusEl.className=`badge import-run-status ${currentState==='completed'?'ok':(currentState==='failed'?'danger':(currentState==='rolled_back'?'gray':'warn'))}`;
        bar.style.width=`${Number(data.progress||0)}%`;
        const base=`${new Intl.NumberFormat('id-ID').format(data.processed_rows||0)} / ${new Intl.NumberFormat('id-ID').format(data.total_rows||0)} baris`;
        if(currentState==='completed'){
          const s=data.summary||{};
          detail.textContent=`${base} · ${s.orders||0} order · ${s.invoices||0} tagihan · ${s.adjustments||0} kekurangan`;
          showClientToast('Import spreadsheet selesai.','success',6000);
          stopped=true;
        }else if(currentState==='failed'){
          detail.textContent=`${base} · ${data.error_message||'Import belum berhasil diselesaikan.'}`;
          showClientToast('Import belum berhasil. File asli tetap tersimpan dan dapat dicoba ulang.','error',7500);
          stopped=true;
        }else if(currentState==='rolled_back'){
          detail.textContent=`${base} · hasil import sudah dibersihkan`;
          stopped=true;
        }else{
          detail.textContent=base;
        }
      }catch(_){
        // Koneksi sementara gagal: coba lagi pada interval berikutnya.
      }
      if(!stopped) window.setTimeout(poll,2500);
    };
    if(!stopped) window.setTimeout(poll,1200);
  });


  // v1.0.28: Cleanup import mendukung review dalam jumlah besar. Pilihan dikirim sebagai satu JSON payload
  // agar tidak terkena max_input_vars PHP; backend memproses order per chunk.
  const cleanupDialog=q('#import-cleanup-dialog');
  const cleanupForm=q('[data-import-cleanup-form]',cleanupDialog||document);
  const cleanupBody=q('[data-cleanup-body]',cleanupDialog||document);
  const cleanupTitle=q('[data-cleanup-title]',cleanupDialog||document);
  const cleanupSubtitle=q('[data-cleanup-subtitle]',cleanupDialog||document);
  const cleanupSearch=q('[data-cleanup-search]',cleanupDialog||document);
  const cleanupFilter=q('[data-cleanup-filter]',cleanupDialog||document);
  const cleanupReason=q('[data-cleanup-reason]',cleanupDialog||document);
  const cleanupSelection=q('[data-cleanup-selection]',cleanupDialog||document);
  const cleanupSelectAll=q('[data-cleanup-select-all]',cleanupDialog||document);
  const cleanupSelectedJson=q('[data-cleanup-selected-json]',cleanupDialog||document);
  let cleanupReviewData=[];

  const escapeHtml=value=>String(value??'').replace(/[&<>"']/g,char=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[char]));
  const cleanupSelected=()=>qa('input[data-cleanup-review-id]:checked',cleanupForm||document);
  const syncCleanupSelection=()=>{
    const selected=cleanupSelected();
    const count=selected.length;
    const all=qa('input[data-cleanup-review-id]',cleanupForm||document);
    if(cleanupSelection) cleanupSelection.textContent=`${count} dari ${all.length} data review dipilih`;
    if(cleanupSelectedJson) cleanupSelectedJson.value=JSON.stringify(selected.map(input=>Number(input.value)).filter(Number.isInteger));
    if(cleanupReason) cleanupReason.required=count>0;
    if(cleanupSelectAll){
      const allSelected=all.length>0 && count===all.length;
      cleanupSelectAll.textContent=allSelected?'Batalkan pilih semua':'Pilih semua';
      cleanupSelectAll.setAttribute('aria-pressed',allSelected?'true':'false');
      cleanupSelectAll.disabled=all.length===0;
    }
    refreshRequiredMarks(cleanupForm||document);
  };
  const applyCleanupFilter=()=>{
    const term=(cleanupSearch?.value||'').trim().toLowerCase();
    const filter=cleanupFilter?.value||'all';
    qa('[data-cleanup-row]',cleanupBody||document).forEach(row=>{
      const text=(row.dataset.search||'').toLowerCase();
      const matchesText=!term||text.includes(term);
      const matchesFilter=filter==='all'
        || (filter==='unlinked'&&row.dataset.linked==='0')
        || (filter==='linked'&&row.dataset.linked==='1')
        || (filter==='approved'&&row.dataset.payment==='approved')
        || (filter==='pending_rejected'&&row.dataset.payment==='pending_rejected')
        || (filter==='changed'&&row.dataset.changed==='1');
      row.hidden=!(matchesText&&matchesFilter);
    });
  };

  const renderCleanupReview=data=>{
    if(!cleanupBody) return;
    cleanupReviewData=data.review||[];
    const safe=data.safe||[];
    const safeExample=safe.slice(0,5).map(row=>`<div class="small">${escapeHtml(row.order_number)} · ${escapeHtml(row.customer)}</div>`).join('');
    const rows=cleanupReviewData.map(row=>{
      const reasons=(row.reasons||[]).map(reason=>`<li>${escapeHtml(reason)}</li>`).join('');
      const linked=!!row.linked;
      return `<label class="cleanup-review-item" data-cleanup-row data-search="${escapeHtml([row.order_number,row.customer,row.batch,row.items].join(' '))}" data-linked="${linked?'1':'0'}" data-payment="${escapeHtml(row.payment_state||'none')}" data-changed="${row.changed?'1':'0'}">
        <input type="checkbox" data-cleanup-review-id value="${Number(row.id)}">
        <div>
          <div class="cleanup-review-head"><div><strong>${escapeHtml(row.order_number)}</strong><div class="small muted">${escapeHtml(row.customer)} · Batch ${escapeHtml(row.batch)}</div></div><span class="badge ${row.action==='approval_required'?'warn':(linked?'ok':'gray')}">${escapeHtml(row.action_label)}</span></div>
          <div class="cleanup-review-meta"><span class="badge gray">${escapeHtml(row.account_status)}</span><span class="badge gray">${escapeHtml(row.payment_status)}</span>${row.changed?'<span class="badge warn">Sudah berubah</span>':''}${row.new_activity?'<span class="badge warn">Aktivitas baru</span>':''}</div>
          <div class="small muted" style="margin-top:7px">${escapeHtml(row.items)}</div>
          ${reasons?`<ul class="cleanup-review-reasons">${reasons}</ul>`:''}
        </div>
      </label>`;
    }).join('');
    cleanupBody.innerHTML=`
      <div class="cleanup-summary"><div class="cleanup-summary-card"><span class="small muted">Aman dibersihkan otomatis</span><strong>${Number(data.safe_count||0)}</strong></div><div class="cleanup-summary-card"><span class="small muted">Perlu ditinjau satu per satu</span><strong>${Number(data.review_count||0)}</strong></div><div class="cleanup-summary-card"><span class="small muted">Sudah dibersihkan sebelumnya</span><strong>${Number(data.already_deleted_count||0)}</strong></div></div>
      ${safe.length?`<div class="cleanup-safe-list"><strong>Data aman</strong><div class="small muted">Belum terhubung akun, tidak berubah, tidak ada aktivitas baru, dan belum ada pembayaran. Data ini ikut dibersihkan otomatis.</div>${safeExample}${safe.length>5?`<div class="small muted">+ ${safe.length-5} data lainnya</div>`:''}</div>`:''}
      <div class="section-head"><div><h3>Review manual</h3><p>Pilih satu per satu. Setiap data diproses sesuai status akun dan pembayaran yang tampil di bawah.</p></div></div>
      <div class="cleanup-review-list">${rows||'<div class="empty">Tidak ada data yang memerlukan review manual.</div>'}</div>`;
    qa('input[data-cleanup-review-id]',cleanupBody).forEach(input=>input.addEventListener('change',syncCleanupSelection));
    syncCleanupSelection();
    applyCleanupFilter();
  };

  qa('[data-import-cleanup-open]').forEach(button=>button.addEventListener('click',async()=>{
    if(!cleanupDialog||!cleanupForm||!cleanupBody) return;
    cleanupForm.action=button.dataset.cleanupUrl||'';
    if(cleanupTitle) cleanupTitle.textContent='Tinjau Data Sebelum Cleanup';
    if(cleanupSubtitle) cleanupSubtitle.textContent=button.dataset.fileName||'';
    if(cleanupReason){cleanupReason.value='';cleanupReason.required=false;}
    if(cleanupSearch) cleanupSearch.value='';
    if(cleanupFilter) cleanupFilter.value='all';
    cleanupBody.innerHTML='<div class="empty">Memuat data hasil import…</div>';
    cleanupDialog.showModal();
    try{
      const res=await fetch(button.dataset.reviewUrl,{headers:{'Accept':'application/json'}});
      const data=await res.json();
      if(!res.ok) throw new Error(data.message||'Data cleanup belum dapat dimuat.');
      if(cleanupSubtitle) cleanupSubtitle.textContent=`${data.file||button.dataset.fileName||''} · ${data.safe_count||0} aman · ${data.review_count||0} perlu review`;
      renderCleanupReview(data);
    }catch(err){
      cleanupBody.innerHTML=`<div class="alert error">${escapeHtml(err.message)}</div>`;
    }
  }));
  cleanupSearch?.addEventListener('input',applyCleanupFilter);
  cleanupFilter?.addEventListener('change',applyCleanupFilter);
  cleanupSelectAll?.addEventListener('click',()=>{
    const inputs=qa('input[data-cleanup-review-id]',cleanupForm||document);
    const shouldSelect=inputs.some(input=>!input.checked);
    inputs.forEach(input=>{input.checked=shouldSelect;});
    syncCleanupSelection();
  });
  cleanupForm?.addEventListener('submit',event=>{
    syncCleanupSelection();
    const selected=cleanupSelected().length;
    if(selected>0 && !cleanupReason?.value.trim()){
      event.preventDefault(); event.stopImmediatePropagation();
      cleanupReason.required=true; renderFieldError(cleanupReason); cleanupReason.focus();
      showClientToast('Isi alasan cleanup untuk data yang dipilih manual.','error',6500);
    }
  },true);

})();

function loadLotusArtworkFallback(image) {
    const fallback = image.dataset.artworkFallback;
    if (!fallback) return;
    delete image.dataset.artworkFallback;
    image.src = fallback;
    const note = image.closest('.product-detail-grid')?.querySelector('[data-illustration-note]');
    if (note) note.hidden = false;
    const caption = image.closest('figure')?.querySelector('[data-artwork-missing-caption]');
    if (caption) caption.textContent = caption.dataset.artworkMissingCaption;
}

document.querySelectorAll('img[data-artwork-fallback]').forEach((image) => {
    image.addEventListener('error', () => loadLotusArtworkFallback(image), { once: true });
    if (image.complete && image.naturalWidth === 0) loadLotusArtworkFallback(image);
});
