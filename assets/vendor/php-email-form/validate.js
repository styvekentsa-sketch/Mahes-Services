/**
* PHP Email Form Validation - v3.11
* URL: https://bootstrapmade.com/php-email-form/
* Author: BootstrapMade.com
*/
(function () {
  "use strict";

  let forms = document.querySelectorAll('.php-email-form');

  forms.forEach( function(e) {
    e.addEventListener('submit', function(event) {
      event.preventDefault();

      let thisForm = this;

      let action = thisForm.getAttribute('action');
      let recaptcha = thisForm.getAttribute('data-recaptcha-site-key');
      
      if( ! action ) {
        displayError(thisForm, 'The form action property is not set!');
        return;
      }
      thisForm.querySelector('.loading').classList.add('d-block');
      thisForm.querySelector('.error-message').classList.remove('d-block');
      thisForm.querySelector('.sent-message').classList.remove('d-block');

      let formData = new FormData( thisForm );

      if ( recaptcha ) {
        if(typeof grecaptcha !== "undefined" ) {
          grecaptcha.ready(function() {
            try {
              grecaptcha.execute(recaptcha, {action: 'php_email_form_submit'})
              .then(token => {
                formData.set('recaptcha-response', token);
                php_email_form_submit(thisForm, action, formData);
              })
            } catch(error) {
              displayError(thisForm, error);
            }
          });
        } else {
          displayError(thisForm, 'The reCaptcha javascript API url is not loaded!')
        }
      } else {
        php_email_form_submit(thisForm, action, formData);
      }
    });
  });

  function php_email_form_submit(thisForm, action, formData) {
    fetch(action, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json, text/plain, */*'
      }
    })
    .then(async response => {
      const text = await response.text();
      let data = null;

      try {
        data = JSON.parse(text);
      } catch (e) {
        // Keep compatibility with the original plugin's plain-text "OK" response.
      }

      if (!response.ok) {
        throw new Error(
          (data && data.error) || text || `${response.status} ${response.statusText} ${response.url}`
        );
      }

      return data !== null ? data : text.trim();
    })
    .then(data => {
      thisForm.querySelector('.loading').classList.remove('d-block');

      const successfulJson = data && typeof data === 'object' && data.ok === true;
      const successfulText = typeof data === 'string' && data === 'OK';

      if (successfulJson || successfulText) {
        thisForm.querySelector('.sent-message').classList.add('d-block');
        thisForm.reset();

        // Booking API responses can provide a success-page redirect.
        if (successfulJson && data.redirect) {
          window.location.href = data.redirect;
        }
        return;
      }

      throw new Error(
        (data && data.error) ||
        (typeof data === 'string' && data) ||
        'Form submission failed and no error message returned from: ' + action
      );
    })
    .catch((error) => {
      displayError(thisForm, error);
    });
  }

  function displayError(thisForm, error) {
    thisForm.querySelector('.loading').classList.remove('d-block');
    thisForm.querySelector('.error-message').innerHTML = error;
    thisForm.querySelector('.error-message').classList.add('d-block');
  }

})();
