# Arquitectura Web de 3 Capas en AWS — EFT (CCY0010)
**Estudiante:** Leonardo Argandoña (`LA`)  
**Servicios:** VPC (2 AZs), ALB, Auto Scaling Group (EC2 Amazon Linux 2023), Amazon RDS MySQL Multi-AZ y Amazon S3.

## Archivos
- `index.php`: Aplicación web PHP conectada a RDS MySQL, consulta de metadatos EC2 (IMDSv2) y carga de recursos estáticos desde S3.
- `user-data.sh`: Script de aprovisionamiento automático para las instancias del Auto Scaling Group.