/* Submit the currency form as soon as a currency is picked. */
document.addEventListener('change', function (event) {
	var select = event.target;
	if (select && select.classList && select.classList.contains('artcs-select') && select.form) {
		select.form.submit();
	}
});
