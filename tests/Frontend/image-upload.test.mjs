import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';

const source = fs.readFileSync(new URL('../../public/js/app.js', import.meta.url), 'utf8');

class Node extends EventTarget {
  dataset = {};
  children = [];
  files = [];
  controls = {};
  append(...children) {
    this.children.push(...children);
    for (const child of children) child.parent = this;
  }
  replaceChildren() { this.children = []; }
  remove() { this.parent.children = this.parent.children.filter(child => child !== this); }
  setAttribute(name, value) { this[name] = value; }
  focus() {}
  querySelector(selector) { return this.controls[selector] ?? null; }
  querySelectorAll() { return []; }
  removeAttribute(name) { delete this[name]; }
}

class FileTransfer {
  files = [];
  items = {add: file => this.files.push(file)};
}

test('appends gallery files, keeps captions, and lets users remove individual photos', () => {
  const single = new Node();
  const singleInput = new Node();
  const singlePreview = new Node();
  const singleImage = new Node();
  const singleFilename = new Node();
  singlePreview.controls.img = singleImage;
  single.controls = {
    'input[type="file"]': singleInput, '[data-image-preview]': singlePreview, '[data-image-filename]': singleFilename,
  };
  const bulk = new Node();
  const bulkInput = new Node();
  const captions = new Node();
  const bulkFilename = new Node();
  bulk.controls = { 'input[type="file"]': bulkInput, '[data-image-filename]': bulkFilename };
  bulkInput.form = new Node();
  bulkInput.form.controls['[data-proof-gallery-captions]'] = captions;
  bulkInput.closest = () => bulk;
  bulkInput.dataset.proofGalleryFiles = '10';
  captions.dataset.previousCaptions = '[]';
  const revoked = [];
  vm.runInNewContext(source, {
    window: {addEventListener() {}},
    DataTransfer: FileTransfer,
    document: {
      addEventListener() {},
      querySelector: selector => selector === '[data-proof-gallery-files]' ? bulkInput : null,
      querySelectorAll: selector => selector === '[data-image-upload]' ? [single, bulk] : [],
      createElement: () => new Node(),
    },
    URL: {createObjectURL: file => `blob:${file.name}`, revokeObjectURL: url => revoked.push(url)},
  });

  singleInput.files = [{name:'product.png'}];
  singleInput.dispatchEvent(new Event('change'));
  assert.equal(singleImage.src, 'blob:product.png');
  assert.equal(singleFilename.textContent, 'product.png');
  assert.equal(singlePreview.hidden, false);

  bulkInput.files = [{name:'first.png'}, {name:'second.png'}];
  bulkInput.dispatchEvent(new Event('change'));
  assert.equal(captions.children.length, 2);
  assert.equal(captions.children[1].children[0].src, 'blob:second.png');
  assert.equal(captions.children[1].children[2].children[1].name, 'captions[]');
  assert.equal(bulkFilename.textContent, '2 foto dipilih');

  const firstCaption = captions.children[0].children[2].children[1];
  firstCaption.value = 'Keterangan tetap disimpan';
  bulkInput.files = [{name:'third.png'}];
  bulkInput.dispatchEvent(new Event('change'));
  assert.deepEqual(bulkInput.files.map(file => file.name), ['first.png', 'second.png', 'third.png']);
  assert.equal(captions.children[0].children[2].children[1].value, 'Keterangan tetap disimpan');
  assert.equal(captions.children[2].children[0].src, 'blob:third.png');

  bulkInput.files = Array.from({length:8}, (_, index) => ({name:`extra-${index}.png`}));
  bulkInput.dispatchEvent(new Event('change'));
  assert.equal(bulkInput.files.length, 3);
  assert.match(bulkFilename.textContent, /3 foto sebelumnya tetap dipilih/);

  captions.children[1].children[3].dispatchEvent(new Event('click'));
  assert.deepEqual(bulkInput.files.map(file => file.name), ['first.png', 'third.png']);
  assert.equal(captions.children[1].children[0].alt, 'Preview foto 2');
  assert.equal(captions.children[0].children[2].children[1].value, 'Keterangan tetap disimpan');
  assert.deepEqual(revoked, ['blob:second.png']);
});
