/**
 *  Pages Authentication
 */
'use strict';

document.addEventListener('DOMContentLoaded', function () {
  (() => {
    const formAuthentication = document.querySelector('#formAuthentication');
    const portalSwitcher = document.querySelector('#portalSwitcher');
    const portalInput = document.querySelector('#loginPortalInput');
    const portalSubtitle = document.querySelector('#portalSubtitle');
    const loginFieldLabel = document.querySelector('#loginFieldLabel');
    const loginInput = formAuthentication ? formAuthentication.querySelector('[name="login"]') : null;
    const STORAGE_KEY = 'tenant_login_portal';
    const authMessages = window.__authValidationMessages || {};

    const portalValidationMessages = {
      staff: authMessages.portal_invalid?.staff || 'Please enter a valid email, employee code, or 10-digit mobile number',
      parent: authMessages.portal_invalid?.parent || 'Please enter a valid Login ID, 10-digit mobile number, or email address',
      student: authMessages.portal_invalid?.student || 'Please enter a valid Student Login ID'
    };

    const getCurrentPortal = () => (portalInput && portalInput.value ? portalInput.value : 'parent');

    const isValidLoginForPortal = (val, portal) => {
      if (!val) return true;
      const isEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val);
      const isMobile = /^[0-9]{10}$/.test(val);

      if (portal === 'parent') {
        return isMobile || isEmail || (!/\s/.test(val) && val.length >= 2);
      }

      if (portal === 'student') {
        return isEmail || (!/\s/.test(val) && val.length >= 2);
      }

      return isMobile || isEmail || (!/\s/.test(val) && val.length >= 2);
    };

    let formValidator = null;

    const activatePortalTab = (portal, persist = true) => {
      if (!portalSwitcher) return;
      const targetBtn = portalSwitcher.querySelector(`[data-portal="${portal}"]`);
      if (!targetBtn || targetBtn.disabled) return;

      portalSwitcher.querySelectorAll('.portal-switch-btn').forEach(btn => {
        const isActive = btn === targetBtn;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
      });

      if (portalInput) {
        portalInput.value = portal;
      }
      if (portalSubtitle && targetBtn.dataset.subtitle) {
        portalSubtitle.textContent = targetBtn.dataset.subtitle;
      }
      if (loginFieldLabel && targetBtn.dataset.label) {
        loginFieldLabel.textContent = targetBtn.dataset.label;
      }
      if (loginInput && targetBtn.dataset.placeholder) {
        loginInput.placeholder = targetBtn.dataset.placeholder;
      }

      if (persist) {
        try {
          window.localStorage.setItem(STORAGE_KEY, portal);
        } catch (e) {
          // Ignore storage restrictions
        }
      }

      if (formValidator) {
        if (typeof formValidator.updateValidatorOption === 'function') {
          formValidator.updateValidatorOption(
            'login',
            'callback',
            'message',
            portalValidationMessages[portal] || portalValidationMessages.staff
          );
        }
        if (loginInput && loginInput.value.trim() !== '') {
          formValidator.revalidateField('login');
        }
      }
    };

    // Form validation for Add new record
    if (formAuthentication && typeof FormValidation !== 'undefined') {
      const isTenantLogin = Boolean(loginInput);
      const passwordValidators = {
        notEmpty: {
          message: authMessages.password_required || 'Please enter your password'
        }
      };

      if (!isTenantLogin) {
        passwordValidators.stringLength = {
          min: 6,
          message: authMessages.password_min || 'Password must be more than 6 characters'
        };
      }

      formValidator = FormValidation.formValidation(formAuthentication, {
        fields: {
          username: {
            validators: {
              notEmpty: {
                message: authMessages.username_required || 'Please enter username'
              },
              stringLength: {
                min: 6,
                message: authMessages.username_min || 'Username must be more than 6 characters'
              }
            }
          },
          login: {
            validators: {
              notEmpty: {
                message: authMessages.login_required || 'Please enter your login ID'
              },
              callback: {
                message: portalValidationMessages[getCurrentPortal()] || portalValidationMessages.staff,
                callback: input => isValidLoginForPortal((input.value || '').trim(), getCurrentPortal())
              }
            }
          },
          email: {
            validators: {
              notEmpty: {
                message: authMessages.email_required || 'Please enter your email'
              },
              emailAddress: {
                message: authMessages.email_invalid || 'Please enter a valid email address'
              }
            }
          },
          'email-username': {
            validators: {
              notEmpty: {
                message: authMessages.email_username_required || 'Please enter email / username'
              },
              stringLength: {
                min: 6,
                message: authMessages.username_min || 'Username must be more than 6 characters'
              }
            }
          },
          password: {
            validators: passwordValidators
          },
          'confirm-password': {
            validators: {
              notEmpty: {
                message: authMessages.confirm_password_required || 'Please confirm password'
              },
              identical: {
                compare: () => formAuthentication.querySelector('[name="password"]').value,
                message: authMessages.confirm_password_mismatch || 'The password and its confirmation do not match'
              },
              stringLength: {
                min: 6,
                message: authMessages.password_min || 'Password must be more than 6 characters'
              }
            }
          },
          terms: {
            validators: {
              notEmpty: {
                message: authMessages.terms_required || 'Please agree to terms & conditions'
              }
            }
          }
        },
        plugins: {
          trigger: new FormValidation.plugins.Trigger(),
          bootstrap5: new FormValidation.plugins.Bootstrap5({
            eleValidClass: '',
            rowSelector: '.form-control-validation'
          }),
          submitButton: new FormValidation.plugins.SubmitButton(),
          defaultSubmit: new FormValidation.plugins.DefaultSubmit(),
          autoFocus: new FormValidation.plugins.AutoFocus()
        },
        init: instance => {
          instance.on('plugins.message.placed', e => {
            if (e.element.parentElement.classList.contains('input-group')) {
              e.element.parentElement.insertAdjacentElement('afterend', e.messageElement);
            }
          });
        }
      });
    }

    if (portalSwitcher) {
      portalSwitcher.addEventListener('click', event => {
        const btn = event.target.closest('.portal-switch-btn');
        if (!btn || btn.disabled) return;
        activatePortalTab(btn.dataset.portal, true);
      });

      if (portalSwitcher.dataset.hasExplicitPortal !== '1') {
        try {
          const savedPortal = window.localStorage.getItem(STORAGE_KEY);
          if (savedPortal) {
            activatePortalTab(savedPortal, false);
          }
        } catch (e) {
          // Ignore storage restrictions
        }
      }
    }

    // Two Steps Verification for numeral input mask
    const numeralMaskElements = document.querySelectorAll('.numeral-mask');

    // Format function for numeral mask
    const formatNumeral = value => value.replace(/\D/g, ''); // Only keep digits

    if (numeralMaskElements.length > 0) {
      numeralMaskElements.forEach(numeralMaskEl => {
        numeralMaskEl.addEventListener('input', event => {
          numeralMaskEl.value = formatNumeral(event.target.value);
        });
      });
    }
  })();
});
