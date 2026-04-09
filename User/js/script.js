document.addEventListener('DOMContentLoaded', function () {
    // Elementos del DOM
    const modalAgendar = document.getElementById('modalAgendar');
    const modalHistorial = document.getElementById('modalHistorial');
    const modalConfirmacion = document.getElementById('modalConfirmacion');
    const formAgendar = document.getElementById('formAgendar');

    // Estado del calendario
    let calYear  = new Date().getFullYear();
    let calMonth = new Date().getMonth();

    // Botones para abrir modales
    document.getElementById('btnAgendar').addEventListener('click', () => {
        modalAgendar.classList.add('active');
    });

    document.getElementById('btnHeroAgendar').addEventListener('click', () => {
        modalAgendar.classList.add('active');
    });

    document.getElementById('btnHistorial').addEventListener('click', () => {
        modalHistorial.classList.add('active');
        cargarHistorial();
    });

    // Botones para cerrar modales
    document.getElementById('btnCerrarAgendar').addEventListener('click', () => {
        modalAgendar.classList.remove('active');
    });

    document.getElementById('btnCerrarHistorial').addEventListener('click', () => {
        modalHistorial.classList.remove('active');
    });

    document.getElementById('btnCerrarConfirmacion').addEventListener('click', () => {
        modalConfirmacion.classList.remove('active');
    });

    document.getElementById('btnOkConfirmacion').addEventListener('click', () => {
        modalConfirmacion.classList.remove('active');
    });

    // Cerrar modales haciendo clic fuera
    window.addEventListener('click', (e) => {
        if (e.target === modalAgendar)      modalAgendar.classList.remove('active');
        if (e.target === modalHistorial)    modalHistorial.classList.remove('active');
        if (e.target === modalConfirmacion) modalConfirmacion.classList.remove('active');
    });

    // Generar calendario con navegación de mes
    function generarCalendario() {
        const calendario = document.getElementById('calendario');

        const mesesNombres = [
            'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
            'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
        ];

        const primerDia  = new Date(calYear, calMonth, 1);
        const ultimoDia  = new Date(calYear, calMonth + 1, 0);
        const diasSemana = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];

        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);

        // Determinar si se puede ir al mes anterior
        const mesActualReal   = new Date();
        const puedeRetroceder = (calYear > mesActualReal.getFullYear()) ||
                                (calYear === mesActualReal.getFullYear() && calMonth > mesActualReal.getMonth());

        // ── Cabecera de navegación (fuera del grid) ──
        let navHtml = `
            <div class="calendario-nav">
                <button type="button" id="btnMesAnterior" ${puedeRetroceder ? '' : 'disabled'}>&#8249;</button>
                <span>${mesesNombres[calMonth]} ${calYear}</span>
                <button type="button" id="btnMesSiguiente">&#8250;</button>
            </div>
        `;

        // ── Grid de días ──
        let gridHtml = '<div class="calendario-grid">';

        // Nombres de días
        diasSemana.forEach(dia => {
            gridHtml += `<div class="dia-nombre">${dia}</div>`;
        });

        // Espacios vacíos antes del primer día
        for (let i = 0; i < primerDia.getDay(); i++) {
            gridHtml += '<div></div>';
        }

        // Días del mes
        for (let i = 1; i <= ultimoDia.getDate(); i++) {
            const fecha    = new Date(calYear, calMonth, i);
            const disabled = fecha < hoy ? 'disabled' : '';
            gridHtml += `
                <div class="dia-calendario ${disabled}" data-dia="${i}">
                    <div class="dia-numero">${i}</div>
                </div>
            `;
        }

        gridHtml += '</div>';

        // Unir nav + grid en el contenedor .calendario
        calendario.innerHTML = navHtml + gridHtml;

        // ── Navegación: mes anterior ──
        document.getElementById('btnMesAnterior').addEventListener('click', () => {
            if (!puedeRetroceder) return;
            calMonth--;
            if (calMonth < 0) { calMonth = 11; calYear--; }
            document.getElementById('fecha').value = '';
            document.getElementById('horasGrid').innerHTML = '';
            generarCalendario();
        });

        // ── Navegación: mes siguiente ──
        document.getElementById('btnMesSiguiente').addEventListener('click', () => {
            calMonth++;
            if (calMonth > 11) { calMonth = 0; calYear++; }
            document.getElementById('fecha').value = '';
            document.getElementById('horasGrid').innerHTML = '';
            generarCalendario();
        });

        // ── Selección de día ──
        document.querySelectorAll('.dia-calendario:not(.disabled)').forEach(dia => {
            dia.addEventListener('click', function () {
                document.querySelectorAll('.dia-calendario').forEach(d => d.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('fecha').value =
                    `${calYear}-${String(calMonth + 1).padStart(2, '0')}-${String(this.dataset.dia).padStart(2, '0')}`;
                generarHoras();
            });
        });
    }

    // Generar horas disponibles
    function generarHoras() {
        const horasGrid = document.getElementById('horasGrid');
        const horas = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00',
                       '15:00', '16:00', '17:00', '18:00', '19:00', '20:00'];

        let html = '';
        horas.forEach(hora => {
            html += `<div class="hora-slot" data-hora="${hora}">${hora}</div>`;
        });

        horasGrid.innerHTML = html;

        document.querySelectorAll('.hora-slot').forEach(slot => {
            slot.addEventListener('click', function () {
                document.querySelectorAll('.hora-slot').forEach(s => s.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('hora').value = this.dataset.hora;
            });
        });
    }

    // Manejar envío del formulario
    formAgendar.addEventListener('submit', async function (e) {
        e.preventDefault();

        // Leer el slug de la barbería desde el campo oculto del formulario
        const slugField = document.getElementById('barberia_slug');

        const cita = {
            nombre:        document.getElementById('nombre').value,
            correo:        document.getElementById('correo').value,
            telefono:      document.getElementById('telefono').value,
            servicio:      document.getElementById('servicio').value,
            barbero:       document.getElementById('barbero').value,
            fecha:         document.getElementById('fecha').value,
            hora:          document.getElementById('hora').value,
            barberia_slug: slugField ? slugField.value : ''
        };

        if (!cita.fecha || !cita.hora) {
            alert('Por favor selecciona una fecha y hora disponibles');
            return;
        }

        try {
            const submitBtn    = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            submitBtn.disabled  = true;

            const formData = new FormData();
            Object.keys(cita).forEach(key => formData.append(key, cita[key]));

            const response = await fetch('procesar_reserva.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            submitBtn.innerHTML = originalText;
            submitBtn.disabled  = false;

            if (result.success) {
                const confirmacionContent = document.getElementById('confirmacionContent');
                confirmacionContent.innerHTML = `
                    <div class="confirmacion-item">
                        <strong>${cita.nombre}</strong>
                        <p><i class="fas fa-envelope"></i> ${cita.correo}</p>
                        <p><i class="fas fa-cut"></i> ${cita.servicio}</p>
                        <p><i class="fas fa-user"></i> ${cita.barbero}</p>
                        <p><i class="fas fa-calendar"></i> ${new Date(cita.fecha).toLocaleDateString('es-ES')} - ${cita.hora}</p>
                        <p style="color: var(--accent); margin-top: 10px;">ID de reserva: #${result.data.id}</p>
                    </div>
                `;

                modalAgendar.classList.remove('active');
                modalConfirmacion.classList.add('active');

                // Resetear formulario (excepto campos readonly)
                document.getElementById('telefono').value = '';
                document.getElementById('servicio').value = '';
                document.getElementById('barbero').value  = '';
                document.getElementById('fecha').value    = '';
                document.getElementById('hora').value     = '';
                document.getElementById('horasGrid').innerHTML = '';

                // Reiniciar el calendario al mes actual
                calYear  = new Date().getFullYear();
                calMonth = new Date().getMonth();
                generarCalendario();

            } else {
                alert('Error: ' + (result.message || 'Error al agendar la cita'));
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Error de conexión con el servidor');
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-check-circle"></i> Confirmar Cita';
            submitBtn.disabled  = false;
        }
    });

    // Cargar historial desde la base de datos
    async function cargarHistorial() {
        const listaCitas = document.getElementById('listaCitas');

        try {
            listaCitas.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text-tertiary,#86868b)"><i class="fas fa-spinner fa-spin" style="font-size:2rem;margin-bottom:12px;display:block;"></i><p>Cargando citas...</p></div>';

            // Pasar el slug de la barbería para filtrar correctamente
            const slugField = document.getElementById('barberia_slug');
            const slug = slugField ? slugField.value : '';
            const url  = slug ? `obtener_historial.php?b=${encodeURIComponent(slug)}` : 'obtener_historial.php';

            const response = await fetch(url);
            const result   = await response.json();

            // El PHP devuelve 'reservas', no 'data'
            const citas = result.reservas || result.data || [];

            if (result.success && citas.length > 0) {
                let html = '';
                citas.forEach(cita => {
                    const hoy       = new Date();
                    hoy.setHours(0, 0, 0, 0);
                    // Normalizar hora (puede venir como HH:MM:SS o HH:MM)
                    const horaStr   = (cita.hora || '').substring(0, 5);
                    const fechaCita = new Date(cita.fecha + 'T' + (cita.hora || '00:00'));
                    const esFutura  = fechaCita >= hoy;

                    // Formatear fecha de forma segura
                    let fechaDisplay = cita.fecha;
                    try {
                        const parts = cita.fecha.split('-');
                        if (parts.length === 3) {
                            fechaDisplay = `${parts[2]}/${parts[1]}/${parts[0]}`;
                        }
                    } catch(e) {}

                    // Badge de estado
                    const estadoColors = {
                        pendiente:  'var(--gold,#b07d3a)',
                        confirmada: '#0071e3',
                        completada: '#34c759',
                        cancelada:  '#ff3b30',
                    };
                    const estadoColor = estadoColors[cita.estado] || 'var(--text-tertiary)';

                    html += `
                        <div class="cita-card">
                            <div class="cita-header">
                                <h3>${escHtml(cita.servicio)}</h3>
                                <span style="font-size:.78rem;font-weight:600;color:${esFutura ? 'var(--gold,#b07d3a)' : 'var(--text-tertiary,#86868b)'}">
                                    ${esFutura ? '● Próxima' : '○ Pasada'}
                                </span>
                            </div>
                            <div class="cita-info"><i class="fas fa-user-tie"></i> ${escHtml(cita.barbero)}</div>
                            <div class="cita-info"><i class="fas fa-calendar"></i> ${fechaDisplay} — ${horaStr}</div>
                            <div class="cita-info"><i class="fas fa-phone"></i> ${escHtml(cita.telefono)}</div>
                            <div class="cita-info"><i class="fas fa-tag"></i>
                                <span style="color:${estadoColor};font-weight:600;text-transform:capitalize;">${escHtml(cita.estado)}</span>
                            </div>
                            ${cita.barberia_nombre ? `<div class="cita-info" style="opacity:.6"><i class="fas fa-store"></i> ${escHtml(cita.barberia_nombre)}</div>` : ''}
                            ${esFutura && cita.estado !== 'cancelada' && cita.estado !== 'completada' ? `
                                <button class="btn-cancelar" onclick="cancelarCita(${cita.id})">
                                    <i class="fas fa-times"></i> Cancelar cita
                                </button>
                            ` : ''}
                        </div>
                    `;
                });
                listaCitas.innerHTML = html;
            } else {
                listaCitas.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">📅</div>
                        <h3>No tienes citas agendadas</h3>
                        <p style="margin-top:8px;">Reserva tu primera cita ahora</p>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error historial:', error);
            listaCitas.innerHTML = `
                <div class="empty-state">
                    <div class="empty-state-icon">❌</div>
                    <h3>Error al cargar las citas</h3>
                    <p style="margin-top:8px;">Intenta de nuevo más tarde</p>
                </div>
            `;
        }
    }

    // Escapar HTML para evitar XSS
    function escHtml(str) {
        if (!str) return '—';
        return String(str)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Función para cancelar cita
    window.cancelarCita = async function (id) {
        if (confirm('¿Estás seguro de cancelar esta cita?')) {
            try {
                const response = await fetch('cancelar_cita.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Cita cancelada exitosamente');
                    cargarHistorial();
                } else {
                    alert('Error al cancelar la cita: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Error de conexión al cancelar la cita');
            }
        }
    };

    // Inicializar calendario
    generarCalendario();
});