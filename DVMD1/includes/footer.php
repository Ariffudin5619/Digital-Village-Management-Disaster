<?php
// Minimal footer fragment
?>
  </main>
  </div>
  </div>
  <footer class="text-center py-3">
    <small>© <?php echo date('Y') ?> DVMD</small>
  </footer>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- SOS modal -->
  <div class="modal fade" id="sosModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Send SOS</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">Message (optional)</label>
            <textarea id="sosMessage" class="form-control" rows="3" placeholder="Describe the situation..."></textarea>
          </div>
          <div class="mb-2 d-flex gap-2">
            <button id="useLocation" type="button" class="btn btn-sm btn-outline-secondary">Use my location</button>
            <span id="locStatus" class="align-self-center text-muted small">No location</span>
          </div>
          <input type="hidden" id="sosLat">
          <input type="hidden" id="sosLng">
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
          <button id="sosSend" type="button" class="btn btn-warning">Send SOS</button>
        </div>
      </div>
    </div>
  </div>

  <script>
    (function(){
      const useBtn = document.getElementById('useLocation');
      const status = document.getElementById('locStatus');
      const latInput = document.getElementById('sosLat');
      const lngInput = document.getElementById('sosLng');
      const sendBtn = document.getElementById('sosSend');
      const msg = document.getElementById('sosMessage');

      if (useBtn) {
        useBtn.addEventListener('click', function(){
          if (!navigator.geolocation) { status.innerText = 'Geolocation not supported'; return; }
          status.innerText = 'Locating…';
          navigator.geolocation.getCurrentPosition(function(pos){
            latInput.value = pos.coords.latitude;
            lngInput.value = pos.coords.longitude;
            status.innerText = 'Location captured';
          }, function(err){
            status.innerText = 'Unable to get location';
          }, { enableHighAccuracy: true, timeout: 8000 });
        });
      }

      if (sendBtn) {
        sendBtn.addEventListener('click', function(){
          sendBtn.disabled = true;
          sendBtn.innerText = 'Sending…';
          const fd = new URLSearchParams();
          fd.append('description', msg.value || 'SOS: rapid assistance requested');
          if (latInput.value) fd.append('lat', latInput.value);
          if (lngInput.value) fd.append('lng', lngInput.value);
          fetch('sos.php', { method: 'POST', body: fd })
            .then(r => r.text())
            .then(txt => { alert(txt || 'SOS sent');
              const modalEl = document.getElementById('sosModal');
              const modal = bootstrap.Modal.getInstance(modalEl);
              modal.hide();
              // reset
              msg.value=''; latInput.value=''; lngInput.value=''; status.innerText='No location';
            })
            .catch(e => { alert('Failed to send SOS'); console.error(e); })
            .finally(()=>{ sendBtn.disabled=false; sendBtn.innerText='Send SOS'; });
        });
      }
    })();
  </script>
</body>
</html>
