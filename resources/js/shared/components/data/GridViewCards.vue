<template><div class="grid"><slot /></div></template>
<style scoped>.grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(15rem, 1fr)); gap: 1rem; }</style>
